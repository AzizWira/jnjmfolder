<?php

namespace App\Http\Controllers;

use App\Models\CatalogOption;
use App\Models\Item;
use App\Models\ItemDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogOptionController extends Controller
{
    public function index()
    {
        return view('owner.options', ['groups' => CatalogOption::orderBy('position')->orderBy('id')->get()->groupBy('kind')]);
    }

    public function save(Request $request, ?CatalogOption $option = null)
    {
        $kind = $option?->kind ?? $request->input('kind');
        $data = $request->validate([
            'kind' => ['required', Rule::in(['member', 'category', 'benefit']), Rule::in([$kind])],
            'label' => ['required', 'string', 'max:120', Rule::unique('catalog_options')->where('kind', $kind)->ignore($option?->id)],
            'position' => 'required|integer|min:0|max:999',
            'family' => [$kind === 'benefit' ? 'required' : 'nullable', Rule::in(['Album', 'Benefit', 'Merchandise'])],
        ]);
        DB::transaction(function () use ($option, $data) {
            // Serialize taxonomy changes so renaming and deleting cannot race.
            CatalogOption::where('kind', $data['kind'])->lockForUpdate()->get();
            $target = $option ? CatalogOption::findOrFail($option->id) : new CatalogOption;
            if ($target->exists && $target->label !== $data['label']) {
                $column = ['member' => 'member', 'category' => 'category', 'benefit' => 'benefit'][$target->kind];
                Item::withTrashed()->where($column, $target->label)->update([$column => $data['label']]);
                ItemDraft::where($column, $target->label)->update([$column => $data['label']]);
            }
            $target->fill($data + ['family' => null])->save();
        });

        return back()->with('success', 'Collection option saved. Existing item classifications were preserved.');
    }

    public function destroy(Request $request, CatalogOption $option)
    {
        $data = $request->validate(['replacement' => 'nullable|integer|exists:catalog_options,id']);
        DB::transaction(function () use ($option, $data) {
            $options = CatalogOption::where('kind', $option->kind)->lockForUpdate()->get();
            $target = $options->firstWhere('id', $option->id);
            abort_unless($target, 404);
            if ($options->count() <= 1) {
                throw ValidationException::withMessages(['replacement' => 'Keep at least one option in each list.']);
            }
            $column = $option->kind;
            $replacement = $options->firstWhere('id', (int) ($data['replacement'] ?? 0));
            if ($replacement?->id === $target->id) {
                throw ValidationException::withMessages(['replacement' => 'Choose a different replacement.']);
            }
            $used = Item::withTrashed()->where($column, $target->label)->exists() || ItemDraft::where($column, $target->label)->exists();
            if ($used && ! $replacement) {
                throw ValidationException::withMessages(['replacement' => 'This option is in use. Choose a replacement to keep those items organized.']);
            }
            if ($replacement) {
                Item::withTrashed()->where($column, $target->label)->update([$column => $replacement->label]);
                ItemDraft::where($column, $target->label)->update([$column => $replacement->label]);
            }
            $target->delete();
        });

        return back()->with('success', 'Collection option removed.');
    }
}
