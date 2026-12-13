@extends('layouts.app')
@section('title', ($page === 'home' ? 'JNJM Folder' : ['gallery'=>'Gallery','folder'=>'My Folder','more'=>'More'][$page]).' · Collecting Every Little Memory')
@section('content')
@if($page === 'home')
<section class="hero">
    <div class="hero-copy"><p class="eyebrow">THE JENO &amp; JAEMIN ARCHIVE</p><h1>Every little memory,<br><em>in one folder.</em></h1><p class="hero-description">A space to collect, organize, and keep track of JNJM merch.</p><div class="inline-actions"><a class="button" href="/gallery" data-nav>Explore the archive</a><a class="quiet-link" href="/my-folder" data-nav>Open my folder</a></div><p class="handwritten">a little corner for the things you love</p></div>
    <div class="hero-illustration"><img src="/assets/brand/folder-cover.svg" alt="JNJM Folder with colorful collection dividers, photocards, and flowers" width="3500" height="2000" fetchpriority="high"></div>
</section>
<div class="archive-ribbon"><span>JENO</span><span class="ribbon-heart"><x-icon name="heart"/></span><span>JAEMIN</span><span class="ribbon-note">photocards &amp; little keepsakes</span><span>{{ $totalItems }} memories archived</span></div>
@elseif($page !== 'more')
<section class="page-intro"><p class="eyebrow">{{ $page === 'folder' ? 'YOUR OWN LITTLE CORNER' : 'THE JNJM ARCHIVE' }}</p><h1>{{ $page === 'folder' ? 'My Folder' : 'The Gallery' }}<em>.</em></h1><p>{{ $page === 'folder' ? 'The ones you have, the ones you love, and the ones on your wishlist.' : 'Find a familiar face. Discover your next little keepsake.' }}</p></section>
@endif

@if($page === 'more')
@include('partials.more')

@else
<section class="catalog-section" data-detail-ids="{{ $navigationIds->toJson() }}">
    <div class="section-heading"><div><p class="eyebrow">{{ $page === 'home' ? 'FRESHLY FILED' : ($page === 'folder' ? 'SAVED BY YOU' : 'FIND YOUR LITTLE KEEPSAKES') }}</p><h2>{{ $page === 'home' ? 'Recently added' : ($page === 'folder' ? 'Your collection' : 'Browse the archive') }}</h2></div><span class="item-count">{{ $totalResults }} {{ $page === 'folder' ? 'saved' : 'items' }}</span>@if($page === 'home')<a href="/gallery" data-nav class="quiet-link">View all items</a>@endif</div>
    @if($page !== 'home')
    <form class="archive-filters" method="get" action="{{ $page === 'folder' ? '/my-folder' : '/gallery' }}" data-filter-form>
        <div class="search-row"><label class="search-field"><x-icon name="search"/><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search a title or era…" aria-label="Search archive" maxlength="100"></label><button type="button" class="button button-secondary filter-toggle" aria-expanded="true" aria-controls="filter-options"><x-icon name="filters"/>Filters</button></div>
        <div class="filter-options" id="filter-options">
            @foreach(['member' => ['Members', \App\Models\CatalogOption::labels('member'), 'All members'], 'category' => ['Item category', \App\Models\CatalogOption::labels('category'), 'All types'], 'benefit' => ['Benefit type', \App\Models\CatalogOption::labels('benefit'), 'All benefits']] as $name => [$label, $options, $all])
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
    @if($page === 'gallery')
    <div class="era-collection">
    @foreach($eraPagination as $era)
    @php($eraItems = $items->where('era_id', $era->id))
    <details class="era-section" open><summary><div><span class="eyebrow">ERA / ALBUM / EVENT</span><h2>{{ $era->name }}</h2></div><span>{{ $eraItems->count() }} items</span></summary><div class="era-contents">
        @foreach($eraItems->groupBy('member') as $member => $memberItems)
        <section class="member-section"><h3 class="member-heading">{{ $member }}<span>{{ $memberItems->count() }} items</span></h3>
            @foreach($memberItems->groupBy('category') as $category => $categoryItems)
            <section class="category-section"><h4>{{ $category }}</h4>
                @foreach($categoryItems->groupBy(fn($item) => $benefitFamilies[$item->benefit] ?? 'Benefit') as $family => $familyItems)
                <section class="benefit-section"><h5>{{ $family }}</h5>
                    @foreach($familyItems->groupBy('benefit') as $benefit => $benefitItems)
                    @if($benefit !== $family)<p class="benefit-label">{{ $benefit }}</p>@endif
                    <div class="card-grid">@foreach($benefitItems as $item)@include('partials.photocard')@endforeach</div>
                    @endforeach
                </section>@endforeach
            </section>@endforeach
        </section>@endforeach
    </div></details>
    @endforeach
    </div>
    @else
    <div class="card-grid">
    @foreach($items as $item)
        @include('partials.photocard')
    @endforeach
    </div>
    @endif
    @endif
    @if($page === 'folder' && $items->hasPages())<nav class="pagination" aria-label="Archive pages">@if($items->previousPageUrl())<a class="button button-secondary" href="{{ $items->previousPageUrl() }}" data-nav>Previous</a>@endif<span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>@if($items->nextPageUrl())<a class="button button-secondary" href="{{ $items->nextPageUrl() }}" data-nav>Next</a>@endif</nav>@endif
@if($page === 'gallery' && $eraPagination->hasPages())<nav class="pagination" aria-label="Gallery eras">@if($eraPagination->previousPageUrl())<a href="{{ $eraPagination->previousPageUrl() }}" data-nav class="button button-secondary">Previous eras</a>@endif<span>Page {{ $eraPagination->currentPage() }} of {{ $eraPagination->lastPage() }}</span>@if($eraPagination->nextPageUrl())<a href="{{ $eraPagination->nextPageUrl() }}" data-nav class="button button-secondary">Next eras</a>@endif</nav>@endif
</section>
@endif
@endsection
