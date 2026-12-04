@extends('owner.layout')
@section('title', 'Era & album · Owner studio')
@section('studio')
<header class="studio-heading"><p class="eyebrow">OWNER WORKSPACE</p><h1>Era & album</h1><p>Rapikan chapter koleksi dan tambahkan era baru.</p></header>
<section class="paper-panel studio-form-panel"><x-icon name="gallery" class="large-icon"/><h2>Make room for a new era</h2><p>Tambahkan era, album, atau event baru. Member, kategori, dan benefit memakai pilihan yang sudah disepakati.</p><form class="stack-form" method="post" action="/owner/eras">@csrf<label>Era / Album / Event<input name="name" maxlength="100" required placeholder="A new little chapter"></label><button class="button button-secondary">Add era</button></form><div class="era-list">@foreach($eras as $era)<span class="tag">{{ $era->name }}</span>@endforeach</div></section>
@endsection
