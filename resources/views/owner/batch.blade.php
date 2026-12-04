@extends('owner.layout')
@section('title', 'Upload beberapa gambar · Owner studio')
@section('studio')
<section id="batch-editor" data-batch-id="{{ $batch->id }}" data-version="{{ $batch->version }}">
    <header class="studio-heading"><p class="eyebrow">ONE LITTLE TABLE, MANY MEMORIES</p><h1>Siapkan koleksimu.</h1><p>Tambahkan baris, isi detail lewat popup, lalu publish semuanya sekaligus.</p></header>
    <div class="batch-top paper-panel">
        <label class="field-label">Nama draf<input id="batch-title" value="{{ $batch->title }}" maxlength="120" required></label>
        <div class="inline-actions"><button type="button" class="button button-secondary button-small" data-batch-action="pick"><x-icon name="gallery"/>Pilih beberapa gambar</button><a class="quiet-link" href="{{ route('owner.drafts') }}">Daftar draf</a></div>
        <input id="batch-files" type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>
        <small class="muted">Maksimal 50 item per draf. JPG, PNG, WebP · 8 MB / 16 MP per gambar. Gambar draf ikut dihitung dalam kuota storage.</small>
    </div>
    <p id="batch-feedback" class="notice" role="status" aria-live="polite">Draf hanya terlihat oleh akun owner yang membuatnya.</p>
    <div class="paper-panel batch-table-panel"><div class="studio-table-wrap"><table class="studio-table batch-table"><thead><tr><th scope="col">No.</th><th scope="col">Preview</th><th scope="col">Judul & detail</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody id="batch-rows"></tbody></table></div>
    <button type="button" class="batch-add" data-batch-action="add"><x-icon name="folder"/>Tambah baris</button></div>
    <div class="batch-actionbar" aria-label="Simpan dan publish"><div><strong id="batch-count">0 item</strong><span id="batch-save-state">Belum disimpan</span></div><button type="button" class="button button-small button-secondary" data-batch-action="save">Simpan draf</button><button type="button" class="button button-small" data-batch-action="publish">Publish semua</button></div>
    <script type="application/json" id="batch-initial">@json($rows)</script>
</section>
<dialog id="batch-row-dialog" class="batch-row-dialog" aria-labelledby="batch-row-title">
    <button type="button" class="close-dialog" data-close aria-label="Tutup detail item">Tutup</button>
    <header><p class="eyebrow">A LITTLE DETAIL</p><h2 id="batch-row-title">Detail item</h2><p class="muted">Detail yang belum lengkap tetap boleh disimpan sebagai draf.</p></header>
    <form id="batch-row-form" class="batch-row-form">
        <aside><button type="button" class="batch-modal-preview" data-batch-preview aria-label="Perbesar preview gambar"><img id="batch-photo-preview" src="/assets/logo/Artboard%201.svg" alt="Preview gambar"><span>Klik untuk perbesar</span></button><label class="field-label">Upload gambar<input id="batch-photo" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, WebP · maks. 8 MB / 16 MP. Rasio asli tetap disimpan.</small></label></aside>
        <div class="stack-form"><label>Judul<input name="title" maxlength="150" placeholder="Nama photocard atau merchandise"></label><div class="batch-field-pair"><label>Member<select name="member">@foreach(config('jnjm.members') as $option)<option>{{ $option }}</option>@endforeach</select></label><label>Era / Album / Event<select name="era_id"><option value="">Pilih era</option>@foreach($eras as $era)<option value="{{ $era->id }}">{{ $era->name }}</option>@endforeach</select></label></div><div class="batch-field-pair"><label>Kategori<select name="category">@foreach(config('jnjm.categories') as $option)<option>{{ $option }}</option>@endforeach</select></label><label>Benefit<select name="benefit">@foreach(config('jnjm.benefits') as $option)<option>{{ $option }}</option>@endforeach</select></label></div><label>Keterangan<textarea name="description" rows="3" maxlength="3000" placeholder="Catatan kecil untuk item ini (opsional)"></textarea></label><p id="batch-row-feedback" role="alert"></p><div class="inline-actions"><button class="button button-small" type="submit">Simpan detail ke draf</button><button type="button" class="text-button" data-close>Batal</button></div></div>
    </form>
</dialog>
<dialog id="batch-remove-dialog" class="confirm-dialog" aria-labelledby="batch-remove-title"><x-icon name="folder" class="large-icon"/><h2 id="batch-remove-title">Hapus baris ini?</h2><p id="batch-remove-copy"></p><div class="inline-actions"><button type="button" class="button" id="batch-remove-confirm">Ya, hapus baris</button><button type="button" class="text-button" data-close autofocus>Batal</button></div></dialog>
<dialog id="batch-publish-dialog" class="confirm-dialog" aria-labelledby="batch-publish-title"><x-icon name="gallery" class="large-icon"/><h2 id="batch-publish-title">Publish koleksi ini?</h2><p id="batch-publish-copy"></p><div class="inline-actions"><button type="button" class="button" id="batch-publish-confirm">Ya, publish semua</button><button type="button" class="text-button" data-close autofocus>Periksa lagi</button></div></dialog>
<dialog id="batch-leave-dialog" class="confirm-dialog" aria-labelledby="batch-leave-title"><x-icon name="folder" class="large-icon"/><h2 id="batch-leave-title">Masih ada perubahan.</h2><p>Perubahan yang belum disimpan akan hilang jika kamu meninggalkan halaman. Simpan draf dahulu agar bisa dilanjutkan nanti.</p><div class="inline-actions"><button type="button" class="button" data-close>Tetap di sini</button><button type="button" class="text-button" id="batch-leave-confirm">Tinggalkan halaman</button></div></dialog>
@endsection
