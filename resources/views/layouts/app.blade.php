<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F5F5F3">
    <meta name="description" content="A space to collect, organize, and keep track of Jeno & Jaemin merch. Every little memory, in one folder.">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>@yield('title', 'JNJM Folder · Collecting Every Little Memory')</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/assets/brand/app.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/icon-192.png">
    <link rel="stylesheet" href="/assets/app.css?v=23">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('jnjm-theme')||'light'}catch(e){}</script>
    <script src="/assets/app.js?v=22" defer></script>
    <script src="/assets/owner-upload.js?v=22" defer></script>
    <script src="/assets/local-drafts.js?v=22" defer></script>
    <script src="/assets/search-select.js?v=22" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="top-note">A little archive, a lot of love. <span>For Jeno &amp; Jaemin.</span></div>
<header class="site-header">
    <a href="/" data-nav class="brand" aria-label="JNJM Folder Home"><img class="theme-day" src="/assets/brand/day.svg" alt="JNJM Folder" width="216" height="36"><img class="theme-night" src="/assets/brand/night.svg?v=22" alt="JNJM Folder" width="216" height="36"></a>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="/" data-nav data-route="/" @class(['active' => request()->is('/')])><x-icon name="home"/><span>Home</span></a>
        <a href="/gallery" data-nav data-route="/gallery" @class(['active' => request()->is('gallery')])><x-icon name="gallery"/><span>Gallery</span></a>
        <a href="/my-folder" data-nav data-route="/my-folder" @class(['active' => request()->is('my-folder')])><x-icon name="folder"/><span>My Folder</span></a>
        <a href="/more" data-nav data-route="/more" @class(['active' => request()->is('more')])><x-icon name="settings"/><span>More</span></a>
    </nav>
    <div class="header-actions">
        <button type="button" class="button button-small button-secondary install-button" data-install aria-label="Install app" title="Install app"><x-icon name="download"/></button>
        <x-theme-switch/>
        @auth
            <a class="account-link" href="{{ auth()->user()->isOwner() ? '/owner' : '/more' }}">{{ auth()->user()->isOwner() ? 'Studio owner' : 'My account' }}</a>
        @else
            <a class="button button-small" href="/login">Sign in</a>
        @endauth
    </div>
</header>
<main id="main" tabindex="-1">
    @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @yield('content')
</main>
<footer class="site-footer"><img class="theme-day" src="/assets/brand/day.svg" alt="JNJM Folder" width="142" height="23"><img class="theme-night" src="/assets/brand/night.svg?v=22" alt="JNJM Folder" width="142" height="23"><p>Collecting Every Little Memory</p><a href="/more" data-nav>About &amp; user guide</a></footer>
@php($music = \App\Models\SiteSetting::find(1))
@if($music?->music_enabled && $music?->music_path)
<div class="music-player" aria-label="Background music">
    <x-icon name="music"/><div class="track-copy"><small>IN THE BACKGROUND</small><span>{{ $music->music_title ?: 'A little soundtrack' }}</span></div>
    <button type="button" class="icon-button" id="music-toggle" aria-label="Play music"><x-icon name="play"/></button>
    <label class="volume-label">Volume<input id="music-volume" type="range" min="0" max="1" step="0.05" value="0.35" aria-label="Music volume"></label>
    <audio id="background-audio" src="/storage/{{ $music->music_path }}" preload="none" loop></audio>
</div>
@endif
<aside class="install-offer" id="install-offer" aria-label="Install JNJM Folder" hidden>
    <x-icon name="folder" class="large-icon"/><div><small>YOUR FOLDER, A LITTLE CLOSER</small><h2>A home for your memories.</h2><p>Add JNJM Folder to your home screen for an easy way back to your collection.</p><div class="inline-actions"><button class="button button-small" type="button" data-install>Install app</button><button class="text-button" type="button" id="dismiss-install">Not now</button></div></div>
</aside>
<dialog id="detail-dialog" class="detail-dialog" aria-labelledby="detail-title"><button type="button" class="close-dialog" data-close aria-label="Close details">Close</button><nav class="detail-navigation" aria-label="Photocard navigation"><button type="button" class="button button-secondary button-small" data-detail-step="-1">Previous</button><span id="detail-counter" aria-live="polite"></span><button type="button" class="button button-secondary button-small" data-detail-step="1">Next</button></nav><div id="detail-content"></div></dialog>
<dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-title"><x-icon name="folder" class="large-icon"/><h2 id="confirm-title">Reset your folder?</h2><p>All collection statuses and Favorites will be cleared. You can browse and mark the archive again at any time.</p><div class="inline-actions"><button type="button" class="button" id="confirm-reset">Yes, reset folder</button><button type="button" class="text-button" data-close>Cancel</button></div></dialog>
<dialog id="install-guide" class="confirm-dialog" aria-labelledby="install-title"><x-icon name="download" class="large-icon"/><h2 id="install-title">Keep your folder close.</h2><p id="install-help">Open your browser menu and choose “Install app” or “Add to Home Screen”. On iPhone, use Safari, tap Share, then choose “Add to Home Screen”.</p><button type="button" class="button" data-close>Got it</button></dialog>
<dialog id="signout-dialog" class="confirm-dialog" aria-labelledby="signout-title" aria-describedby="signout-description"><x-icon name="folder" class="large-icon"/><h2 id="signout-title">Are you sure you want to sign out?</h2><p id="signout-description">You can sign in again whenever you want to open your collection.</p><div class="inline-actions"><button type="button" class="button" id="confirm-signout">Yes, sign out</button><button type="button" class="text-button" data-close autofocus>Cancel</button></div></dialog>
<dialog id="delete-dialog" class="confirm-dialog" aria-labelledby="delete-title"><x-icon name="folder" class="large-icon"/><h2 id="delete-title">Permanently delete this item?</h2><p><strong id="delete-item-name"></strong> and its collection marks and image file will be permanently deleted. This cannot be undone.</p><div class="inline-actions"><button type="button" class="button" id="confirm-delete">Yes, delete permanently</button><button type="button" class="text-button" data-close autofocus>Cancel</button></div></dialog><dialog id="archive-dialog" class="confirm-dialog" aria-labelledby="archive-title"><x-icon name="folder" class="large-icon"/><h2 id="archive-title">Archive this item?</h2><p><strong id="archive-item-name"></strong> will be hidden from Gallery. Its image and collection marks will be kept so you can restore it from the archive.</p><div class="inline-actions"><button type="button" class="button" id="confirm-archive">Yes, archive item</button><button type="button" class="text-button" data-close autofocus>Cancel</button></div></dialog><dialog id="owner-preview-dialog" class="owner-preview-dialog" aria-label="Large image preview"><button type="button" class="close-dialog" data-close aria-label="Close preview">Close</button><img id="owner-image-preview" src="/assets/brand/day.svg" alt="Image preview"></dialog>
<dialog id="draft-delete-dialog" class="confirm-dialog" aria-labelledby="draft-delete-title"><x-icon name="folder" class="large-icon"/><h2 id="draft-delete-title">Delete this draft?</h2><p><strong id="draft-delete-name"></strong> and all its rows will be deleted. Images not used by other items will also be removed. This cannot be undone.</p><div class="inline-actions"><button type="button" class="button" id="confirm-draft-delete">Yes, delete draft</button><button type="button" class="text-button" data-close autofocus>Cancel</button></div></dialog>
<div id="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
