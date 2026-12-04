@extends('layouts.app')
@section('content')
<div class="studio-shell">
    <aside class="studio-sidebar">
        <div class="studio-brand"><x-icon name="folder" class="large-icon"/><div><small>JNJM FOLDER</small><h2>Owner studio</h2></div></div>
        <p class="studio-sidebar-note">A little care for every memory.</p>
        <nav aria-label="Navigasi studio owner" class="studio-nav">
            @foreach([['owner', 'home', 'Dashboard'], ['owner.items', 'gallery', 'Kelola gambar'], ['owner.drafts', 'folder', 'Draf gambar'], ['owner.music.index', 'music', 'Musik'], ['owner.users', 'owned', 'Anggota'], ['owner.eras', 'folder', 'Era & album']] as [$route, $icon, $label])
            @php($active = $route === 'owner.items' ? request()->is('owner/items*') : ($route === 'owner.drafts' ? request()->is('owner/drafts*') : request()->routeIs($route)))
            <a href="{{ route($route) }}" @class(['studio-nav-link', 'active' => $active]) @if($active) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $label }}</span></a>
            @endforeach
        </nav>
        <a class="quiet-link studio-return" href="/gallery">Kembali ke Gallery</a>
    </aside>
    <div class="studio-content">@yield('studio')</div>
</div>
@endsection
