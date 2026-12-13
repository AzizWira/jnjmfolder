@extends('layouts.app')
@section('content')
<div class="studio-shell">
    <aside class="studio-sidebar">
        <div class="studio-brand"><x-icon name="folder" class="large-icon"/><div><small>JNJM FOLDER</small><h2>Owner studio</h2></div></div>
        <p class="studio-sidebar-note">A little care for every memory.</p>
        <nav aria-label="Owner studio navigation" class="studio-nav">
            @foreach([['owner', 'home', 'Dashboard'], ['owner.items', 'gallery', 'Manage images'], ['owner.drafts', 'folder', 'Image drafts'], ['owner.music.index', 'music', 'Music'], ['owner.users', 'owned', 'Members'], ['owner.eras', 'folder', 'Eras & albums'], ['owner.options', 'filters', 'Collection settings']] as [$route, $icon, $label])
            @php($active = $route === 'owner.items' ? request()->is('owner/items*') : ($route === 'owner.drafts' ? request()->is('owner/drafts*') : request()->routeIs($route)))
            <a href="{{ route($route) }}" @class(['studio-nav-link', 'active' => $active]) @if($active) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $label }}</span></a>
            @endforeach
        </nav>
        <a class="quiet-link studio-return" href="/gallery">Back to Gallery</a>
    </aside>
    <div class="studio-content">@yield('studio')</div>
</div>
@endsection
