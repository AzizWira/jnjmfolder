@extends('layouts.app')
@section('title', 'Your folder is waiting · JNJM Folder')
@section('content')
<section class="centered-page paper-panel"><x-icon name="folder" class="empty-icon"/><p class="eyebrow">A LITTLE HELLO</p><h1>Welcome back<em>.</em></h1><p>Confirm below to open your personal folder.</p><form method="post" action="{{ route('auth.consume', ['token' => $token]) }}">@csrf<button class="button">Open my folder</button></form><p class="small-copy">This sign-in link can only be used once.</p></section>
@endsection
