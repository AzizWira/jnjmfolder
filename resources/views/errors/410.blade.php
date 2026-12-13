@extends('layouts.app')
@section('title', 'A fresh link, please · JNJM Folder')
@section('content')
<section class="centered-page paper-panel"><x-icon name="folder" class="empty-icon"/><h1>A fresh<br><em>little link.</em></h1><p>This sign-in link has been used or has expired. Request a new link to open your folder.</p><a href="/login" class="button">Get a new sign-in link</a></section>
@endsection
