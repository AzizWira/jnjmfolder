        @php($state = $states->get($item->id))
        <article class="photocard" data-card="{{ $item->id }}">
            <button class="photo-open" data-item="{{ $item->id }}" aria-label="View {{ $item->title }}"><span class="photo-sleeve"><img src="{{ $item->image }}" alt="{{ $item->title }}" width="220" height="340" loading="{{ $loop->index < 8 ? 'eager' : 'lazy' }}"><span class="card-status" @if(!$state?->status) hidden @endif>{{ config('jnjm.statuses')[$state?->status] ?? '' }}</span></span><span class="card-title">{{ $item->title }}</span><span class="card-meta">{{ $item->era->name }} · {{ $item->benefit }}</span></button>
            <button type="button" class="favorite-button {{ $state?->favorite ? 'is-favorite' : '' }}" data-favorite="{{ $item->id }}" aria-label="Favorite {{ $item->title }}" aria-pressed="{{ $state?->favorite ? 'true' : 'false' }}"><x-icon name="heart"/></button>
        </article>
