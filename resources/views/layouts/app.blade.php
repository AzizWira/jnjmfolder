<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F5F5F3">
    <meta name="description" content="A space to collect, organize, and keep track of Jeno & Jaemin merch. Every little memory, in one folder.">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>@yield('title', 'JNJM Folder · Collecting Every Little Memory')</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/assets/app-icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/icon-192.png">
    <link rel="stylesheet" href="/assets/app.css?v=19">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('jnjm-theme')||'light'}catch(e){}</script>
    <script src="/assets/app.js?v=19" defer></script>
    <script src="/assets/owner-upload.js?v=19" defer></script>
    <script src="/assets/local-drafts.js?v=19" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Langsung ke konten</a>
<div class="top-note">A little archive, a lot of love. <span>For Jeno &amp; Jaemin.</span></div>
<header class="site-header">
    <a href="/" data-nav class="brand" aria-label="JNJM Folder Home"><img src="/assets/logo/Artboard%201.svg" alt="JNJM folder" width="215" height="36"></a>
    <nav class="main-nav" aria-label="Navigasi utama">
        <a href="/" data-nav data-route="/" @class(['active' => request()->is('/')])><x-icon name="home"/><span>Home</span></a>
        <a href="/gallery" data-nav data-route="/gallery" @class(['active' => request()->is('gallery')])><x-icon name="gallery"/><span>Gallery</span></a>
        <a href="/my-folder" data-nav data-route="/my-folder" @class(['active' => request()->is('my-folder')])><x-icon name="folder"/><span>My Folder</span></a>
        <a href="/more" data-nav data-route="/more" @class(['active' => request()->is('more')])><x-icon name="settings"/><span>More</span></a>
    </nav>
    <div class="header-actions">
        <button type="button" class="button button-small button-secondary install-button" data-install aria-label="Pasang aplikasi" title="Pasang aplikasi"><x-icon name="download"/></button>
        <button class="theme-switch" type="button" role="switch" aria-checked="false" aria-label="Dark mode" title="Ganti tema"><x-icon name="sun"/><span class="switch-track"><span></span></span><x-icon name="moon"/></button>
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
<footer class="site-footer"><img src="/assets/logo/Artboard%201.svg" alt="JNJM folder" width="135" height="23"><p>Collecting Every Little Memory</p><a href="/more" data-nav>About &amp; user guide</a></footer>
@php($music = \App\Models\SiteSetting::find(1))
@if($music?->music_enabled && $music?->music_path)
<div class="music-player" aria-label="Background music">
    <x-icon name="music"/><div class="track-copy"><small>IN THE BACKGROUND</small><span>{{ $music->music_title ?: 'A little soundtrack' }}</span></div>
    <button type="button" class="icon-button" id="music-toggle" aria-label="Putar musik"><x-icon name="play"/></button>
    <label class="volume-label">Volume<input id="music-volume" type="range" min="0" max="1" step="0.05" value="0.35" aria-label="Volume musik"></label>
    <audio id="background-audio" src="/storage/{{ $music->music_path }}" preload="none" loop></audio>
</div>
@endif
<aside class="install-offer" id="install-offer" aria-label="Pasang JNJM Folder" hidden>
    <x-icon name="folder" class="large-icon"/><div><small>YOUR FOLDER, A LITTLE CLOSER</small><h2>A home for your memories.</h2><p>Pasang JNJM Folder di layar utama, biar mudah dibuka lagi.</p><div class="inline-actions"><button class="button button-small" type="button" data-install>Pasang aplikasi</button><button class="text-button" type="button" id="dismiss-install">Nanti saja</button></div></div>
</aside>
<dialog id="detail-dialog" class="detail-dialog" aria-labelledby="detail-title"><button type="button" class="close-dialog" data-close aria-label="Tutup detail">Tutup</button><nav class="detail-navigation" aria-label="Navigasi photocard"><button type="button" class="button button-secondary button-small" data-detail-step="-1">Sebelumnya</button><span id="detail-counter" aria-live="polite"></span><button type="button" class="button button-secondary button-small" data-detail-step="1">Berikutnya</button></nav><div id="detail-content"></div></dialog>
<dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-title"><x-icon name="folder" class="large-icon"/><h2 id="confirm-title">Reset your folder?</h2><p>Semua status koleksi dan Favorite akan dikosongkan. Katalog tetap bisa kamu jelajahi dan tandai lagi.</p><div class="inline-actions"><button type="button" class="button" id="confirm-reset">Ya, reset folder</button><button type="button" class="text-button" data-close>Batal</button></div></dialog>
<dialog id="install-guide" class="confirm-dialog" aria-labelledby="install-title"><x-icon name="download" class="large-icon"/><h2 id="install-title">Keep your folder close.</h2><p id="install-help">Buka menu browser lalu pilih “Install app” atau “Add to Home Screen”. Di iPhone, buka dengan Safari lalu pilih Bagikan dan “Add to Home Screen”.</p><button type="button" class="button" data-close>Mengerti</button></dialog>
<dialog id="signout-dialog" class="confirm-dialog" aria-labelledby="signout-title" aria-describedby="signout-description"><x-icon name="folder" class="large-icon"/><h2 id="signout-title">Yakin mau keluar?</h2><p id="signout-description">Kamu bisa masuk kembali kapan saja untuk membuka koleksimu.</p><div class="inline-actions"><button type="button" class="button" id="confirm-signout">Ya, keluar</button><button type="button" class="text-button" data-close autofocus>Batal</button></div></dialog>
<dialog id="delete-dialog" class="confirm-dialog" aria-labelledby="delete-title"><x-icon name="folder" class="large-icon"/><h2 id="delete-title">Hapus item permanen?</h2><p><strong id="delete-item-name"></strong> beserta tanda koleksi terkait dan file gambarnya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p><div class="inline-actions"><button type="button" class="button" id="confirm-delete">Ya, hapus permanen</button><button type="button" class="text-button" data-close autofocus>Batal</button></div></dialog><dialog id="archive-dialog" class="confirm-dialog" aria-labelledby="archive-title"><x-icon name="folder" class="large-icon"/><h2 id="archive-title">Arsipkan item ini?</h2><p><strong id="archive-item-name"></strong> akan disembunyikan dari Gallery. Gambar dan tanda koleksi tetap tersimpan. Kamu bisa memulihkannya dari daftar arsip.</p><div class="inline-actions"><button type="button" class="button" id="confirm-archive">Ya, arsipkan</button><button type="button" class="text-button" data-close autofocus>Batal</button></div></dialog><dialog id="owner-preview-dialog" class="owner-preview-dialog" aria-label="Preview gambar besar"><button type="button" class="close-dialog" data-close aria-label="Tutup preview">Tutup</button><img id="owner-image-preview" src="/assets/logo/Artboard%201.svg" alt="Preview gambar"></dialog>
<dialog id="draft-delete-dialog" class="confirm-dialog" aria-labelledby="draft-delete-title"><x-icon name="folder" class="large-icon"/><h2 id="draft-delete-title">Hapus draf ini?</h2><p><strong id="draft-delete-name"></strong> beserta semua barisnya akan dihapus. Gambar yang tidak dipakai item lain juga dihapus dari storage. Tindakan ini tidak dapat dibatalkan.</p><div class="inline-actions"><button type="button" class="button" id="confirm-draft-delete">Ya, hapus draf</button><button type="button" class="text-button" data-close autofocus>Batal</button></div></dialog>
<div id="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
