<?php

namespace App\Http\Controllers;

use App\Models\CatalogOption;
use App\Models\Era;
use App\Models\Item;
use App\Models\UploadBatch;
use App\Services\ItemImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UploadBatchController extends Controller
{
    public function index(Request $request)
    {
        return view('owner.drafts', ['batches' => UploadBatch::where('user_id', $request->user()->id)->where('status', 'draft')->withCount('rows')->latest('updated_at')->paginate(15)]);
    }

    public function create()
    {
        return view('owner.batch', ['batch' => new UploadBatch(['id' => (string) Str::uuid(), 'title' => 'Upload '.now()->format('d M Y'), 'version' => 0]), 'rows' => [], 'eras' => Era::orderBy('name')->get()]);
    }

    public function edit(Request $request, string $batch)
    {
        $batch = UploadBatch::where('user_id', $request->user()->id)->where('status', 'draft')->findOrFail($batch);

        return view('owner.batch', ['batch' => $batch, 'rows' => $batch->rows, 'legacy' => true, 'eras' => Era::orderBy('name')->get()]);
    }

    private function lockedBatch(Request $request, string $id, bool $create = false): UploadBatch
    {
        if ($create) {
            // The UUID is also the retry key; a failed/retried request cannot create a duplicate row.
            UploadBatch::firstOrCreate(['id' => $id], ['user_id' => $request->user()->id, 'title' => $request->input('batch_title'), 'version' => 0, 'status' => $request->boolean('temporary') ? 'uploading' : 'draft']);
        }
        $batch = UploadBatch::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($id);
        abort_unless(in_array($batch->status, ['draft', 'uploading'], true), 409, 'This draft has already been published. Open image management to see the results.');
        abort_if($batch->version !== (int) $request->input('version'), 409, 'This draft changed in another tab or an earlier request was saved. Reload the draft before continuing.');

        return $batch;
    }

    public function saveRow(Request $request, string $batch, string $row)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:0', 'batch_title' => 'required|string|max:120',
            'temporary' => 'sometimes|boolean',
            'title' => 'nullable|string|max:150', 'era_id' => 'nullable|exists:eras,id',
            'member' => ['nullable', Rule::in(CatalogOption::labels('member'))],
            'category' => ['nullable', Rule::in(CatalogOption::labels('category'))],
            'benefit' => ['nullable', Rule::in(CatalogOption::labels('benefit'))],
            'description' => 'nullable|string|max:3000', 'position' => 'required|integer|min:0|max:49',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192|dimensions:max_width=8000,max_height=8000',
        ]);
        $newImage = null;
        try {
            // Check ownership before accepting or processing a file.
            $existing = UploadBatch::find($batch);
            abort_if($existing && $existing->user_id !== $request->user()->id, 404);
            if ($request->hasFile('photo')) {
                $newImage = app(ItemImages::class)->store($request->file('photo')->getPathname());
            }
            $result = DB::transaction(function () use ($request, $batch, $row, $data, $newImage) {
                $batch = $this->lockedBatch($request, $batch, true);
                $draft = $batch->rows()->find($row);
                if (! $draft && $batch->rows()->count() >= 50) {
                    throw ValidationException::withMessages(['rows' => 'A draft can contain up to 50 items. Start a new draft for more items.']);
                }
                $draft ??= $batch->rows()->make(['id' => $row]);
                $oldImage = $draft->image;
                $draft->fill(collect($data)->except(['version', 'batch_title', 'photo', 'temporary'])->all());
                if ($newImage) {
                    $draft->image = $newImage;
                }
                $draft->save();
                $batch->update(['title' => $data['batch_title'], 'version' => $batch->version + 1]);
                if ($newImage && $oldImage) {
                    DB::afterCommit(fn () => app(ItemImages::class)->deleteIfUnused($oldImage));
                }

                return ['row' => $draft, 'version' => $batch->version];
            });
        } catch (\Throwable $error) {
            if ($newImage) {
                app(ItemImages::class)->deleteIfUnused($newImage);
            }
            throw $error;
        }

        return response()->json($result);
    }

    public function removeRow(Request $request, string $batch, string $row)
    {
        $request->validate(['version' => 'required|integer|min:0']);
        $version = DB::transaction(function () use ($request, $batch, $row) {
            $batch = $this->lockedBatch($request, $batch);
            $draft = $batch->rows()->findOrFail($row);
            $image = $draft->image;
            $draft->delete();
            $batch->increment('version');
            DB::afterCommit(fn () => app(ItemImages::class)->deleteIfUnused($image));

            return $batch->version;
        });

        return response()->json(compact('version'));
    }

    public function publish(Request $request, string $batch)
    {
        $request->validate(['version' => 'required|integer|min:0']);
        $count = DB::transaction(function () use ($request, $batch) {
            $previous = UploadBatch::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($batch);
            if ($previous->status === 'published') {
                return $previous->published_count;
            }
            $batch = $this->lockedBatch($request, $batch);
            $rows = $batch->rows()->get();
            if ($rows->isEmpty()) {
                throw ValidationException::withMessages(['rows' => 'Add at least one item before publishing.']);
            }
            foreach ($rows as $index => $row) {
                foreach (['title', 'era_id', 'member', 'category', 'benefit', 'image'] as $field) {
                    if (! $row->$field) {
                        throw ValidationException::withMessages(['rows' => 'Row '.($index + 1).' is incomplete. Add a title, image, member, era, category, and benefit before publishing.']);
                    }
                }
            }
            foreach ($rows as $row) {
                Item::create($row->only(['title', 'era_id', 'member', 'category', 'benefit', 'image', 'description']));
            }
            // Keep the completed batch as an idempotency receipt; images now belong to Items.
            $batch->rows()->delete();
            $batch->update(['status' => 'published', 'published_count' => $rows->count(), 'version' => $batch->version + 1]);

            return $rows->count();
        });

        $request->session()->flash('success', $count.' items were published to Gallery.');

        return response()->json(['count' => $count, 'redirect' => route('owner.items')]);
    }

    public function destroy(Request $request, string $batch)
    {
        DB::transaction(function () use ($request, $batch) {
            $batch = UploadBatch::where('user_id', $request->user()->id)->where('status', 'draft')->lockForUpdate()->findOrFail($batch);
            $images = $batch->rows()->pluck('image');
            $batch->delete();
            DB::afterCommit(function () use ($images) {
                foreach ($images as $image) {
                    app(ItemImages::class)->deleteIfUnused($image);
                }
            });
        });

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('owner.drafts')->with('success', 'The draft and its unused images were deleted.');
    }

    private function clearRows(UploadBatch $batch): void
    {
        $images = $batch->rows()->pluck('image');
        $batch->rows()->delete();
        DB::afterCommit(function () use ($images) {
            foreach ($images as $image) {
                app(ItemImages::class)->deleteIfUnused($image);
            }
        });
    }

    public function prepareUpload(Request $request, string $batch)
    {
        $data = $request->validate(['title' => 'required|string|max:120', 'revision' => 'nullable|uuid']);
        $result = DB::transaction(function () use ($request, $batch, $data) {
            // Clean up interrupted uploads from this owner when they return to publish.
            foreach (UploadBatch::where('user_id', $request->user()->id)->where('status', 'uploading')->where('updated_at', '<', now()->subDay())->lockForUpdate()->get() as $abandoned) {
                $this->clearRows($abandoned);
                $abandoned->delete();
            }
            UploadBatch::firstOrCreate(['id' => $batch], ['user_id' => $request->user()->id, 'title' => $data['title'], 'status' => 'uploading', 'local_revision' => $data['revision'] ?? null]);
            $batch = UploadBatch::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($batch);
            if ($batch->status === 'published') {
                abort_if($batch->local_revision !== ($data['revision'] ?? null), 409, 'An earlier version was published. New changes are still in the device draft. Check Gallery before starting another upload.');

                return ['published' => true, 'count' => $batch->published_count, 'redirect' => route('owner.items')];
            }
            abort_unless($batch->status === 'uploading', 409, 'A legacy server draft still exists. Use its editor or move it to this device first.');
            $this->clearRows($batch);
            $batch->update(['title' => $data['title'], 'version' => $batch->version + 1, 'local_revision' => $data['revision'] ?? null]);

            return ['published' => false, 'version' => $batch->version];
        });

        return response()->json($result);
    }

    public function cancelUpload(Request $request, string $batch)
    {
        DB::transaction(function () use ($request, $batch) {
            $batch = UploadBatch::where('user_id', $request->user()->id)->lockForUpdate()->find($batch);
            if ($batch && $batch->status === 'uploading') {
                $this->clearRows($batch);
                $batch->delete();
            }
        });

        return response()->json(['cancelled' => true]);
    }
}
