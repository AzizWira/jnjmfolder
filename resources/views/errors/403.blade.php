@extends('layouts.app')
@section('title', 'A private little corner · JNJM Folder')
@section('content')
<section class="centered-page paper-panel"><x-icon name="folder" class="empty-icon"/><h1>A private<br><em>little corner.</em></h1><p>This page is only available to owners. Open My Folder to see your collection.</p><a href="/my-folder" class="button">Open My Folder</a></section>
@endsection
