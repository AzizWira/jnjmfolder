@extends('layouts.app')
@section('title', ($page === 'home' ? 'JNJM Folder' : ['gallery'=>'Gallery','folder'=>'My Folder','more'=>'More'][$page]).' · Collecting Every Little Memory')
@section('content')
@if($page === 'home')
<section class="hero">
    <div class="hero-copy"><p class="eyebrow">THE JENO &amp; JAEMIN ARCHIVE</p><h1>Every little memory,<br><em>in one folder.</em></h1><p class="hero-description">A space to collect, organize, and keep track of JNJM merch.</p><div class="inline-actions"><a class="button" href="/gallery" data-nav>Explore the archive</a><a class="quiet-link" href="/my-folder" data-nav>Open my folder</a></div><p class="handwritten">a little corner for the things you love</p></div>
    <div class="hero-album" aria-label="JNJM Folder collection cover">
        <div class="album-tab">MY LITTLE ARCHIVE</div><div class="album-spine"></div>
        <div class="album-cover"><img class="cover-logo" src="/assets/logo/Artboard%201.svg" alt="JNJM folder"><p>Collecting Every Little Memory</p><div class="cover-window"><x-icon name="gallery"/><x-icon name="heart"/></div><span class="cover-caption">JENO + JAEMIN<br>A collection of little keepsakes</span></div>
        <div class="album-sticker"><x-icon name="folder"/>made to be<br>kept close</div>
    </div>
</section>
<div class="archive-ribbon"><span>JENO</span><span class="ribbon-heart"><x-icon name="heart"/></span><span>JAEMIN</span><span class="ribbon-note">photocards &amp; little keepsakes</span><span>{{ $totalItems }} memories archived</span></div>
@elseif($page !== 'more')
<section class="page-intro"><p class="eyebrow">{{ $page === 'folder' ? 'YOUR OWN LITTLE CORNER' : 'THE JNJM ARCHIVE' }}</p><h1>{{ $page === 'folder' ? 'My Folder' : 'The Gallery' }}<em>.</em></h1><p>{{ $page === 'folder' ? 'The ones you have, the ones you love, and the ones on your wishlist.' : 'Find a familiar face. Discover your next little keepsake.' }}</p></section>
@endif

@if($page === 'more')
<section class="page-intro"><p class="eyebrow">MAKE YOURSELF AT HOME</p><h1>A little more<em>.</em></h1><p>Your account, little preferences, and a guide to the folder.</p></section>
<div class="more-grid">
    <section class="paper-panel"><x-icon name="folder" class="large-icon"/><h2>Your little corner</h2>@auth<p class="account-name">{{ auth()->user()->name }}</p><p class="muted break-word">{{ auth()->user()->email }}</p><a href="/my-folder" class="button" data-nav>Open My Folder</a>@if(auth()->user()->isOwner())<a href="/owner" class="quiet-link block-link">Open owner studio</a>@endif<form method="post" action="/logout" class="block-link" data-confirm-signout>@csrf<button class="text-button">Sign out</button></form>@else<p>Sign in to keep your collection safe and open it on another device.</p><a class="button" href="/login">Find my folder</a>@endauth</section>
    <section class="paper-panel"><x-icon name="sun" class="large-icon"/><h2>Just your style</h2><p>Light pages or a quieter night-time palette. Your choice stays on this device.</p><button class="theme-switch" type="button" role="switch" aria-checked="false" aria-label="Dark mode"><x-icon name="sun"/><span class="switch-track"><span></span></span><x-icon name="moon"/></button><h3>Keep it close</h3><p>Add JNJM Folder to your home screen for a little shortcut to your archive.</p><button type="button" class="button button-secondary" data-install><x-icon name="download"/>Pasang aplikasi</button></section>
    <section class="paper-panel wide-panel"><p class="eyebrow">A QUICK LITTLE GUIDE</p><h2>How to keep your memories</h2><div class="guide-grid"><div><x-icon name="gallery"/><h3>Browse the archive</h3><p>Explore Gallery and use the filters to find a member, era, item category, or benefit. Open a card for its details.</p></div><div><x-icon name="owned"/><h3>Make it yours</h3><p>Sign in, then choose Have, Want, On the Way, or Won’t Collect. Tap Favorite independently for the ones you love.</p></div><div><x-icon name="folder"/><h3>Keep track</h3><p>Your marked items appear in My Folder. Untracked items stay in Gallery. Reset clears all your marks, including Favorite.</p></div></div></section>
    <section class="paper-panel wide-panel about-panel"><img src="/assets/logo/Artboard%201.svg" alt="JNJM folder" width="250"><h2>Collecting Every Little Memory</h2><p>A fan-made space for Jeno &amp; Jaemin collectors to organize the little things they love. Photographs and merchandise belong to their respective rights holders. This archive is independently maintained.</p></section>
</div>
@else
<section class="catalog-section" data-detail-ids="{{ $navigationIds->toJson() }}">
    <div class="section-heading"><div><p class="eyebrow">{{ $page === 'home' ? 'FRESHLY FILED' : ($page === 'folder' ? 'SAVED BY YOU' : 'FIND YOUR LITTLE KEEPSAKES') }}</p><h2>{{ $page === 'home' ? 'Recently added' : ($page === 'folder' ? 'Your collection' : 'Browse the archive') }}</h2></div><span class="item-count">{{ $items->total() }} {{ $page === 'folder' ? 'saved' : 'items' }}</span>@if($page === 'home')<a href="/gallery" data-nav class="quiet-link">View all items</a>@endif</div>
    @if($page !== 'home')
    <form class="archive-filters" method="get" action="{{ $page === 'folder' ? '/my-folder' : '/gallery' }}" data-filter-form>
        <div class="search-row"><label class="search-field"><x-icon name="search"/><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search a title or era…" aria-label="Search archive" maxlength="100"></label><button type="button" class="button button-secondary filter-toggle" aria-expanded="true" aria-controls="filter-options"><x-icon name="settings"/>Filters</button></div>
        <div class="filter-options" id="filter-options">
            @foreach(['member' => ['Members', config('jnjm.members'), 'All members'], 'category' => ['Item category', config('jnjm.categories'), 'All types'], 'benefit' => ['Benefit type', config('jnjm.benefits'), 'All benefits']] as $name => [$label, $options, $all])
            <fieldset class="filter-group"><legend>{{ $label }}</legend><div class="filter-choices"><label class="filter-chip"><input type="radio" name="{{ $name }}" value="" @checked(empty($filters[$name]))><span>{{ $all }}</span></label>@foreach($options as $option)<label class="filter-chip"><input type="radio" name="{{ $name }}" value="{{ $option }}" @checked(($filters[$name] ?? '') === $option)><span>{{ $option }}</span></label>@endforeach</div></fieldset>
            @endforeach
            <div class="filter-bottom"><label class="era-field">Era / Album / Event<select name="era"><option value="">All eras</option>@foreach($eras as $era)<option value="{{ $era->id }}" @selected(($filters['era'] ?? '') == $era->id)>{{ $era->name }}</option>@endforeach</select></label><div class="inline-actions"><a href="{{ $page === 'folder' ? '/my-folder' : '/gallery' }}" data-nav class="text-button">Reset filters</a><button class="button button-small">Apply filters</button></div></div>
        </div>
        @if($page === 'folder')<input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">@endif
    </form>
    @endif
    @if($page === 'folder')
    <div class="folder-toolbar"><nav class="status-tabs" aria-label="Collection status">@foreach(['' => 'All', 'favorite' => 'Favorites'] + config('jnjm.statuses') as $key => $label)<a data-nav href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}" @class(['selected' => ($filters['status'] ?? '') === $key])>{{ $label }}</a>@endforeach</nav><form method="post" action="/my-folder/reset" id="reset-folder-form">@csrf<button type="button" class="text-button danger-text" id="open-reset">Reset folder</button></form></div>
    @endif
    @if($items->isEmpty())<div class="empty-state"><x-icon name="folder" class="empty-icon"/><h2>{{ $page === 'folder' && empty(array_filter($filters)) ? 'Your next memory is waiting.' : 'No little keepsakes here yet.' }}</h2><p>{{ $page === 'folder' ? 'Find an item in Gallery and mark a status or Favorite to keep it here.' : 'Try another search or reset your filters.' }}</p><a href="/gallery" class="button" data-nav>Explore Gallery</a></div>
    @else
    <div class="card-grid">
    @foreach($items as $item)
        @php($state = $states->get($item->id))
        <article class="photocard" data-card="{{ $item->id }}">
            <button class="photo-open" data-item="{{ $item->id }}" aria-label="View {{ $item->title }}"><span class="photo-sleeve"><img src="{{ $item->image }}" alt="{{ $item->title }}" width="220" height="340" loading="{{ $loop->index < 8 ? 'eager' : 'lazy' }}"><span class="card-status" @if(!$state?->status) hidden @endif>{{ config('jnjm.statuses')[$state?->status] ?? '' }}</span></span><span class="card-title">{{ $item->title }}</span><span class="card-meta">{{ $item->era->name }} · {{ $item->benefit }}</span></button>
            <button type="button" class="favorite-button {{ $state?->favorite ? 'is-favorite' : '' }}" data-favorite="{{ $item->id }}" aria-label="Favorite {{ $item->title }}" aria-pressed="{{ $state?->favorite ? 'true' : 'false' }}"><x-icon name="heart"/></button>
        </article>
    @endforeach
    </div>
    @endif
    @if($items->hasPages())<nav class="pagination" aria-label="Halaman katalog">@if($items->previousPageUrl())<a class="button button-secondary" href="{{ $items->previousPageUrl() }}" data-nav>Sebelumnya</a>@endif<span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>@if($items->nextPageUrl())<a class="button button-secondary" href="{{ $items->nextPageUrl() }}" data-nav>Berikutnya</a>@endif</nav>@endif
</section>
@endif
@endsection
