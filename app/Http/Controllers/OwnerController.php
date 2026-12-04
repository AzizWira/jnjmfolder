<?php

namespace App\Http\Controllers;

use App\Models\Era;
use App\Models\Item;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ItemImages;
use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OwnerController extends Controller
{
    public function index()
    {
        $months = collect(range(5, 0))->map(function ($offset) {
            $month = now()->startOfMonth()->subMonths($offset);

            return ['label' => $month->translatedFormat('M Y'), 'value' => User::where('created_at', '>=', $month)->where('created_at', '<', $month->copy()->addMonth())->count()];
        });

        return view('owner.index', [
            'months' => $months,
            'members' => collect(config('jnjm.members'))->map(fn ($member) => ['label' => $member, 'value' => Item::where('member', $member)->count()]),
            'storageUsed' => app(UploadStorage::class)->usedBytes(),
            'stats' => ['Anggota terdaftar' => User::count(), 'Anggota baru bulan ini' => User::where('created_at', '>=', now()->startOfMonth())->count(), 'Item aktif' => Item::count(), 'Item diarsipkan' => Item::onlyTrashed()->count()],
        ]);
    }

    public function items(Request $request)
    {
        $query = Item::with('era')->latest('id');
        if ($request->query('status') === 'archived') {
            $query->onlyTrashed();
        }
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 150);
        $query->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'));

        return view('owner.items', ['items' => $query->paginate(16)->withQueryString()]);
    }

    public function musicPage()
    {
        return view('owner.music', ['setting' => SiteSetting::findOrFail(1)]);
    }

    public function eras()
    {
        return view('owner.eras', ['eras' => Era::orderBy('name')->get()]);
    }

    public function users(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 150);
        $users = User::query()->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
            $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
        }))->latest('id')->paginate(20)->withQueryString();

        return view('owner.users', compact('users'));
    }

    public function edit(Item $item)
    {
        return view('owner.item', ['item' => $item, 'eras' => Era::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('owner.item', ['item' => new Item, 'eras' => Era::orderBy('name')->get()]);
    }

    public function save(Request $request, ?Item $item = null)
    {
        $item ??= new Item;
        $data = $request->validate([
            'title' => 'required|string|max:150', 'era_id' => 'required|exists:eras,id',
            'member' => ['required', Rule::in(config('jnjm.members'))],
            'category' => ['required', Rule::in(config('jnjm.categories'))],
            'benefit' => ['required', Rule::in(config('jnjm.benefits'))],
            'description' => 'nullable|string|max:3000',
            'photo' => [$item->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
        ]);
        unset($data['photo']);
        $newPath = null;
        try {
            if ($request->hasFile('photo')) {
                $newPath = app(ItemImages::class)->store($request->file('photo')->getPathname());
                $data['image'] = $newPath;
            }
            DB::transaction(function () use ($item, $data) {
                $target = $item->exists ? Item::whereKey($item->id)->lockForUpdate()->firstOrFail() : $item;
                $target->fill($data)->save();
            });
        } catch (\Throwable $error) {
            if ($newPath) {
                app(ItemImages::class)->deleteIfUnused($newPath);
            }
            throw $error;
        }

        return redirect('/owner/items')->with('success', 'Item berhasil disimpan di archive.');
    }

    public function archive(Item $item)
    {
        $item->delete();

        return back()->with('success', 'Item diarsipkan. Bisa dipulihkan dari dashboard.');
    }

    public function restore(int $id)
    {
        Item::onlyTrashed()->findOrFail($id)->restore();

        return back()->with('success', 'Item kembali tampil di katalog.');
    }

    public function destroy(int $id)
    {
        DB::transaction(function () use ($id) {
            Item::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail()->forceDelete();
        });

        return back()->with('success', 'Item dan file gambarnya sudah dihapus permanen.');
    }

    public function era(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:eras,name']);
        Era::create($data);

        return back()->with('success', 'Era baru ditambahkan.');
    }

    public function music(Request $request)
    {
        $data = $request->validate([
            'music_title' => 'nullable|string|max:120', 'music' => 'nullable|file|mimes:mp3,wav,ogg,m4a|max:15360',
            'music_enabled' => 'sometimes|boolean', 'remove' => 'sometimes|boolean',
        ]);
        $newPath = $request->hasFile('music') ? app(UploadStorage::class)->storeAudio($request->file('music')) : null;
        try {
            $oldPath = DB::transaction(function () use ($data, $newPath) {
                $setting = SiteSetting::whereKey(1)->lockForUpdate()->firstOrFail();
                $oldPath = $setting->music_path;
                $setting->music_path = ($data['remove'] ?? false) ? null : ($newPath ?? $oldPath);
                $setting->music_title = $data['music_title'] ?? $setting->music_title;
                $setting->music_enabled = (bool) ($data['music_enabled'] ?? false) && (bool) $setting->music_path;
                $setting->save();

                return $oldPath !== $setting->music_path ? $oldPath : null;
            });
        } catch (\Throwable $error) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $error;
        }
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }
        if (($data['remove'] ?? false) && $newPath) {
            Storage::disk('public')->delete($newPath);
        }

        return back()->with('success', 'Pengaturan musik disimpan.');
    }
}
