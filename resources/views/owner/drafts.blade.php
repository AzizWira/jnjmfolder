@extends('owner.layout')
@section('title', 'Draf gambar · Owner studio')
@section('studio')
<header class="studio-heading"><p class="eyebrow">LITTLE MEMORIES IN PROGRESS</p><h1>Draf gambar</h1><p>Draf pribadi akunmu. Lanjutkan detailnya kapan saja sebelum dipublish ke Gallery.</p></header>
<section class="paper-panel"><div class="section-heading"><h2>{{ $batches->total() }} draf tersimpan</h2><a href="{{ route('owner.create') }}" class="button button-small">Buat draf baru</a></div>
@forelse($batches as $batch)<article class="draft-list-row"><div><h3>{{ $batch->title }}</h3><p class="muted">{{ $batch->rows_count }} item · Diperbarui {{ $batch->updated_at->format('d M Y, H:i') }}</p></div><div class="inline-actions"><a href="{{ route('owner.drafts.edit', $batch) }}" class="button button-small button-secondary">Lanjutkan</a><form method="post" action="{{ route('owner.drafts.destroy', $batch) }}" data-confirm-draft data-item-title="{{ $batch->title }}">@csrf @method('DELETE')<button class="text-button danger-text">Hapus draf</button></form></div></article>@empty<p class="studio-empty">Belum ada draf. Mulai dari satu baris atau pilih beberapa gambar sekaligus.</p>@endforelse
<nav class="pagination" aria-label="Halaman draf">@if($batches->previousPageUrl())<a href="{{ $batches->previousPageUrl() }}" class="button button-secondary">Sebelumnya</a>@endif<span>{{ $batches->currentPage() }} / {{ $batches->lastPage() }}</span>@if($batches->nextPageUrl())<a href="{{ $batches->nextPageUrl() }}" class="button button-secondary">Berikutnya</a>@endif</nav></section>
@endsection
