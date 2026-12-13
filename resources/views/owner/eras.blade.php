@extends('owner.layout')
@section('title', 'Eras & albums · Owner studio')
@section('studio')
<header class="studio-heading"><p class="eyebrow">OWNER WORKSPACE</p><h1>Eras & albums</h1><p>Organize your collection chapters and add new eras.</p></header>
<section class="paper-panel studio-form-panel"><x-icon name="gallery" class="large-icon"/><h2>Make room for a new era</h2><p>Add an era, album, or event. Manage members, categories, and benefits in Collection settings.</p><form class="stack-form" method="post" action="/owner/eras">@csrf<label>Era / Album / Event<input name="name" maxlength="100" required placeholder="A new little chapter"></label><button class="button button-secondary">Add era</button></form><div class="era-list">@foreach($eras as $era)<span class="tag">{{ $era->name }}</span>@endforeach</div></section>
@endsection
