@extends('owner.layout')
@section('title', 'Dashboard · Owner studio')
@section('studio')
<header class="studio-heading"><p class="eyebrow">A LITTLE LOOK AT YOUR ARCHIVE</p><h1>Welcome to your studio.</h1><p>Look after your archive, welcome collectors, and watch your folder grow.</p></header>
<div class="studio-stat-grid">@foreach($stats as $label => $value)<div class="stat"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach</div>
<div class="studio-charts">
    <section class="paper-panel signup-chart"><div class="section-heading"><div><p class="eyebrow">GROWING TOGETHER</p><h2>New members</h2></div><span class="tag">Last 6 months</span></div><p>Accounts registered each month, including owners.</p>
        @php($maximum = max(1, $months->max('value')))
        <div class="signup-bars" role="img" aria-label="New member registrations over the last six months">
        @foreach($months as $month)<div class="signup-column"><strong>{{ $month['value'] }}</strong><div class="signup-track"><div class="signup-bar" style="height: {{ $month['value'] / $maximum * 100 }}%"></div></div><span>{{ $month['label'] }}</span></div>@endforeach
        </div>
        <details class="chart-data"><summary>View chart data</summary><ul>@foreach($months as $month)<li>{{ $month['label'] }}: {{ $month['value'] }} members</li>@endforeach</ul></details>
    </section>
    <section class="paper-panel"><p class="eyebrow">ROOM FOR MEMORIES</p><h2>Upload storage</h2>
        @php($percent = min(100, $storageUsed / config('jnjm.storage_limit_bytes') * 100))
        <div class="storage-ring" style="--used: {{ $percent }}%" role="img" aria-label="Storage used {{ number_format($percent, 1) }} percent"><div><strong>{{ number_format($percent, 1) }}%</strong><span>used</span></div></div>
        <p class="storage-caption"><strong>{{ number_format($storageUsed / 1000000, 1) }} MB</strong> / {{ number_format(config('jnjm.storage_limit_bytes') / 1000000) }} MB</p><p class="muted">Images, music, and archived items count toward storage. Permanently remove unused items to make room.</p>
    </section>
    <section class="paper-panel"><p class="eyebrow">IN THE ARCHIVE</p><h2>Items by member</h2><p>The distribution of active items displayed in Gallery.</p>
        @php($total = max(1, $members->sum('value')))
        <div class="member-chart">@foreach($members as $member)<div><div class="member-chart-label"><span>{{ $member['label'] }}</span><strong>{{ $member['value'] }} item</strong></div><div class="member-chart-track"><div style="width: {{ $member['value'] / $total * 100 }}%"></div></div></div>@endforeach</div>
    </section>
    <section class="paper-panel studio-shortcuts"><x-icon name="gallery" class="large-icon"/><h2>A little studio checklist</h2><p>Everything you need to look after the archive has its own place.</p><a href="/owner/items/create" class="button">Add new images</a><a href="/owner/music" class="quiet-link">Manage site music</a><a href="/owner/members" class="quiet-link">View members</a></section>
</div>
@endsection
