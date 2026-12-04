@extends('owner.layout')
@section('title', 'Dashboard · Owner studio')
@section('studio')
<header class="studio-heading"><p class="eyebrow">A LITTLE LOOK AT YOUR ARCHIVE</p><h1>Selamat datang di studio.</h1><p>Rawat koleksi, sambut anggota, dan lihat pertumbuhan foldermu.</p></header>
<div class="studio-stat-grid">@foreach($stats as $label => $value)<div class="stat"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach</div>
<div class="studio-charts">
    <section class="paper-panel signup-chart"><div class="section-heading"><div><p class="eyebrow">GROWING TOGETHER</p><h2>Anggota baru</h2></div><span class="tag">6 bulan terakhir</span></div><p>Jumlah akun yang mendaftar setiap bulan, termasuk owner.</p>
        @php($maximum = max(1, $months->max('value')))
        <div class="signup-bars" role="img" aria-label="Chart pendaftaran anggota enam bulan terakhir">
        @foreach($months as $month)<div class="signup-column"><strong>{{ $month['value'] }}</strong><div class="signup-track"><div class="signup-bar" style="height: {{ $month['value'] / $maximum * 100 }}%"></div></div><span>{{ $month['label'] }}</span></div>@endforeach
        </div>
        <details class="chart-data"><summary>Lihat data chart</summary><ul>@foreach($months as $month)<li>{{ $month['label'] }}: {{ $month['value'] }} anggota</li>@endforeach</ul></details>
    </section>
    <section class="paper-panel"><p class="eyebrow">ROOM FOR MEMORIES</p><h2>Storage unggahan</h2>
        @php($percent = min(100, $storageUsed / config('jnjm.storage_limit_bytes') * 100))
        <div class="storage-ring" style="--used: {{ $percent }}%" role="img" aria-label="Storage terpakai {{ number_format($percent, 1) }} persen"><div><strong>{{ number_format($percent, 1) }}%</strong><span>terpakai</span></div></div>
        <p class="storage-caption"><strong>{{ number_format($storageUsed / 1000000, 1) }} MB</strong> / {{ number_format(config('jnjm.storage_limit_bytes') / 1000000) }} MB</p><p class="muted">Gambar, musik, dan item yang diarsipkan ikut dihitung. Hapus permanen item yang tidak dipakai untuk memberi ruang.</p>
    </section>
    <section class="paper-panel"><p class="eyebrow">IN THE ARCHIVE</p><h2>Item per member</h2><p>Komposisi item aktif yang tampil di Gallery.</p>
        @php($total = max(1, $members->sum('value')))
        <div class="member-chart">@foreach($members as $member)<div><div class="member-chart-label"><span>{{ $member['label'] }}</span><strong>{{ $member['value'] }} item</strong></div><div class="member-chart-track"><div style="width: {{ $member['value'] / $total * 100 }}%"></div></div></div>@endforeach</div>
    </section>
    <section class="paper-panel studio-shortcuts"><x-icon name="gallery" class="large-icon"/><h2>A little studio checklist</h2><p>Semua kebutuhan archive punya tempatnya sendiri.</p><a href="/owner/items/create" class="button">Tambah gambar baru</a><a href="/owner/music" class="quiet-link">Atur musik website</a><a href="/owner/members" class="quiet-link">Lihat daftar anggota</a></section>
</div>
@endsection
