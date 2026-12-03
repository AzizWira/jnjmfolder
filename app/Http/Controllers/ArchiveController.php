<?php

namespace App\Http\Controllers;

use App\Models\CollectionState;
use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ArchiveController extends Controller
{
    public function index(Request $request, string $page = 'home')
    {
        abort_unless(in_array($page, ['home', 'gallery', 'folder', 'more']), 404);
        if ($page === 'folder' && ! $request->user()) {
            return redirect()->guest(route('login'));
        }
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'member' => ['nullable', Rule::in(config('jnjm.members'))],
            'era' => 'nullable|integer', 'category' => ['nullable', Rule::in(config('jnjm.categories'))],
            'benefit' => ['nullable', Rule::in(config('jnjm.benefits'))],
            'status' => ['nullable', Rule::in(array_merge(['favorite'], array_keys(config('jnjm.statuses'))))],
        ]);
        $query = Item::with('era')->latest('id');
        if ($search = $filters['q'] ?? null) {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('era', fn ($era) => $era->where('name', 'like', '%'.$search.'%'));
            });
        }
        foreach (['member' => 'member', 'era' => 'era_id', 'category' => 'category', 'benefit' => 'benefit'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }
        $states = $request->user()
            ? CollectionState::where('user_id', $request->user()->id)->get()->keyBy('item_id') : collect();
        if ($page === 'folder') {
            $query->whereHas('states', function ($query) use ($request, $filters) {
                $query->where('user_id', $request->user()->id)->where(function ($query) {
                    $query->whereNotNull('status')->orWhere('favorite', true);
                });
                $status = $filters['status'] ?? null;
                if ($status === 'favorite') {
                    $query->where('favorite', true);
                } elseif ($status) {
                    $query->where('status', $status);
                }
            });
        }
        $navigationIds = (clone $query)->pluck('id');
        $items = $query->paginate($page === 'home' ? 16 : 48)->withQueryString();

        return view('archive', compact('page', 'items', 'states', 'filters', 'navigationIds') + [
            'eras' => Era::orderBy('name')->get(), 'totalItems' => Item::count(),
            'trackedCount' => $states->filter(fn ($state) => $state->status || $state->favorite)->count(),
            'setting' => SiteSetting::find(1),
        ]);
    }

    public function detail(Request $request, Item $item)
    {
        $item->load('era');

        return response()->json([
            'item' => $item->only(['id', 'title', 'member', 'category', 'benefit', 'image', 'description']) + ['era' => $item->era->name],
            'state' => $request->user() ? CollectionState::where('user_id', $request->user()->id)->where('item_id', $item->id)->first() : null,
            'signedIn' => (bool) $request->user(),
        ]);
    }

    public function updateState(Request $request, Item $item)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(array_keys(config('jnjm.statuses')))],
            'favorite' => 'sometimes|boolean',
        ]);
        $state = DB::transaction(function () use ($request, $item, $data) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $state = CollectionState::firstOrNew(['user_id' => $request->user()->id, 'item_id' => $item->id]);
            $state->fill($data);
            if (! $state->status && ! $state->favorite) {
                $state->delete();
            } else {
                $state->save();
            }

            return ['status' => $state->status, 'favorite' => (bool) $state->favorite];
        });

        return response()->json($state);
    }

    public function reset(Request $request)
    {
        DB::transaction(function () use ($request) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            CollectionState::where('user_id', $request->user()->id)->delete();
        });

        return redirect('/my-folder')->with('success', 'Folder direset. Semua status dan Favorite sudah dikosongkan.');
    }
}
