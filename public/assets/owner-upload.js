(() => {
    let workspace;
    const fields = ['title', 'member', 'era_id', 'category', 'benefit', 'description'];
    const placeholder = '/assets/logo/Artboard%201.svg';
    const escape = (value) => {
        const node = document.createElement('span');
        node.textContent = value ?? '';
        return node.innerHTML.replace(/"/g, '&quot;');
    };
    const errorMessage = (data) => Object.values(data.errors || {}).flat().join(' ') || data.message || 'Belum bisa disimpan. Silakan coba lagi.';

    function init() {
        const root = document.getElementById('batch-editor');
        if (!root || root.dataset.legacy !== '1' || workspace?.root === root) return;
        const form = document.getElementById('batch-row-form');
        const dialog = document.getElementById('batch-row-dialog');
        const title = document.getElementById('batch-title');
        const defaults = Object.fromEntries(fields.map(name => [name, form.elements[name].value]));
        const state = workspace = {
            root, version: Number(root.dataset.version), batch: root.dataset.batchId,
            rows: JSON.parse(document.getElementById('batch-initial').textContent).map(row => ({...row, persisted:true, dirty:false})),
            metadataDirty:false, busy:false, leaving:false,
        };
        let editingId, workingFile, workingUrl, removingId, leaveUrl;
        const feedback = (message, failed = false) => {
            const node = document.getElementById('batch-feedback');
            node.textContent = message;
            node.classList.toggle('error', failed);
        };
        const hasChanges = () => state.modalDirty || state.metadataDirty || state.rows.some(row => row.dirty);
        state.hasChanges = hasChanges;
        const ready = row => ['title','era_id','member','category','benefit'].every(key => String(row[key] || '').trim()) && Boolean(row.image || row.file);
        const source = row => row.preview || row.image || placeholder;
        const newRow = () => ({...defaults, id:crypto.randomUUID(), title:'', image:null, persisted:false, dirty:true});

        function render() {
            document.getElementById('batch-rows').innerHTML = state.rows.map((row,index) => `<tr data-row-id="${row.id}">
                <td>${index+1}</td><td><button type="button" class="batch-thumbnail" data-batch-action="preview" data-row="${row.id}" aria-label="Perbesar gambar baris ${index+1}" ${row.image || row.file ? '' : 'disabled'}><img src="${escape(source(row))}" alt="Preview baris ${index+1}" width="44" height="68"></button></td>
                <td><button type="button" class="batch-title-button" data-batch-action="edit" data-row="${row.id}">${escape(row.title || 'Belum diberi judul')}</button><small>${escape(row.member || 'Pilih member')} · ${escape(row.description ? row.description.slice(0,70) : 'Belum ada keterangan')}</small></td>
                <td>${escape(row.category || 'Belum dipilih')}<small>${escape(row.benefit || 'Pilih benefit')}</small></td>
                <td><span class="tag">${row.dirty || !row.persisted ? 'Belum disimpan' : 'Draf tersimpan'}</span><small>${ready(row) ? 'Siap publish' : 'Detail belum lengkap'}</small></td>
                <td><div class="inline-actions"><button type="button" class="quiet-link" data-batch-action="edit" data-row="${row.id}">${row.persisted ? 'Ubah detail' : 'Isi detail'}</button><button type="button" class="text-button danger-text" data-batch-action="remove" data-row="${row.id}">Hapus</button></div></td></tr>`).join('');
            document.getElementById('batch-count').textContent = `${state.rows.length} item · ${state.rows.filter(ready).length} siap`;
            document.getElementById('batch-save-state').textContent = hasChanges() ? 'Ada perubahan belum disimpan' : state.rows.some(row=>row.persisted) ? 'Draf tersimpan di akunmu' : 'Mulai dari satu baris';
            root.querySelector('[data-batch-action="add"]').disabled = state.rows.length >= 50;
            const migrate = root.querySelector('[data-local-import]');
            if (migrate) migrate.disabled = state.busy || hasChanges();
        }

        async function request(url, data, method = 'POST') {
            // PHP does not parse multipart bodies for native DELETE requests.
            if (method === 'DELETE') { data.append('_method', 'DELETE'); method = 'POST'; }
            const response = await fetch(url, {method, body:data, headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
            const result = await response.json().catch(()=>({}));
            if (!response.ok) throw new Error(response.status === 419 || response.status === 401 ? 'Sesi masuk berakhir. Buka login di tab lain, lalu coba simpan kembali. Jangan tutup halaman ini dahulu.' : response.status >= 500 ? 'Server belum dapat menyimpan. Coba lagi; baris yang sudah tersimpan tetap aman.' : errorMessage(result));
            return result;
        }

        async function saveOne(row) {
            const data = new FormData();
            fields.forEach(key => data.append(key, row[key] || ''));
            data.append('position', state.rows.indexOf(row));
            data.append('version', state.version);
            data.append('batch_title', title.value.trim() || 'Upload gambar');
            if (row.file) data.append('photo', row.file);
            const result = await request(`/owner/drafts/${state.batch}/rows/${row.id}`, data);
            if (row.preview) URL.revokeObjectURL(row.preview);
            Object.assign(row, result.row, {file:null, preview:null, dirty:false, persisted:true});
            state.version = result.version;
            history.replaceState({}, '', `/owner/drafts/${state.batch}`);
        }

        async function saveAll() {
            if (!state.rows.length) throw new Error('Tambahkan setidaknya satu baris untuk menyimpan draf.');
            const pending = state.rows.filter(row => row.dirty || !row.persisted || state.metadataDirty);
            for (let i=0;i<pending.length;i++) {
                feedback(`Menyimpan draf ${i+1} dari ${pending.length}… Jangan tutup halaman dahulu.`);
                await saveOne(pending[i]);
            }
            state.metadataDirty = false;
            render();
            feedback('Draf dan gambar berhasil disimpan. Kamu bisa melanjutkannya dari Daftar draf.');
        }

        async function run(task) {
            if (state.busy) return;
            state.busy = true;
            const controls = [...root.querySelectorAll('button,input'), ...dialog.querySelectorAll('button,input,select,textarea')];
            const disabled = controls.map(control=>control.disabled);
            controls.forEach(control=>control.disabled=true);
            root.setAttribute('aria-busy','true');
            try { await task(); }
            catch(error) { feedback(error.message || 'Koneksi terputus. Coba simpan lagi.', true); document.getElementById('batch-row-feedback').textContent = error.message || 'Koneksi terputus. Coba lagi.'; }
            finally {
                state.busy = false;
                controls.forEach((control,index)=>control.disabled=disabled[index]);
                root.removeAttribute('aria-busy');
                render();
            }
        }

        function clearWorkingUrl() {
            if (workingUrl) URL.revokeObjectURL(workingUrl);
            workingUrl = null;
        }

        function openRow(id) {
            const row = state.rows.find(row=>row.id === id);
            editingId = id; workingFile = row.file || null;
            state.modalDirty = false;
            clearWorkingUrl();
            fields.forEach(key => form.elements[key].value = row[key] ?? defaults[key]);
            document.getElementById('batch-photo').value = '';
            document.getElementById('batch-photo-preview').src = source(row);
            document.getElementById('batch-row-title').textContent = `Detail item · Baris ${state.rows.indexOf(row)+1}`;
            document.getElementById('batch-row-feedback').textContent = '';
            dialog.showModal();
        }

        function checkFile(file) {
            if (file.size > 8*1024*1024) throw new Error(`${file.name}: ukuran melebihi 8 MB.`);
            if (!/\.(jpe?g|png|webp)$/i.test(file.name)) throw new Error(`${file.name}: gunakan JPG, PNG, atau WebP.`);
        }

        root.addEventListener('click', event => {
            const button = event.target.closest('[data-batch-action]');
            if (!button || state.busy) return;
            const action = button.dataset.batchAction;
            const row = state.rows.find(row=>row.id === button.dataset.row);
            if (action === 'add') {
                if (state.rows.length >= 50) return;
                const row = newRow(); state.rows.push(row); render(); openRow(row.id);
            }
            if (action === 'pick') document.getElementById('batch-files').click();
            if (action === 'edit') openRow(row.id);
            if (action === 'preview') showImage(source(row), row.title || 'Preview gambar');
            if (action === 'save') run(saveAll);
            if (action === 'remove') {
                removingId = row.id;
                document.getElementById('batch-remove-copy').textContent = `${row.title || 'Baris ini'} akan dihapus dari draf. Gambar yang tidak dipakai item lain juga akan dihapus dari storage.`;
                document.getElementById('batch-remove-dialog').showModal();
            }
            if (action === 'publish') {
                const incomplete = state.rows.map((row,index)=>ready(row) ? null : index+1).filter(Boolean);
                if (!state.rows.length || incomplete.length) {
                    feedback(incomplete.length ? `Lengkapi baris ${incomplete.join(', ')} terlebih dahulu. Kamu tetap bisa menyimpannya sebagai draf.` : 'Tambahkan item sebelum publish.', true);
                    return;
                }
                document.getElementById('batch-publish-copy').textContent = `${state.rows.length} item akan tampil di Gallery dan bisa dilihat pengunjung. Semua perubahan akan disimpan dahulu.`;
                document.getElementById('batch-publish-dialog').showModal();
            }
        });

        document.getElementById('batch-files').addEventListener('change', event => {
            const files = [...event.target.files];
            const invalid = [];
            for (const file of files) {
                if (state.rows.length >= 50) { invalid.push('Maksimal 50 baris per draf.'); break; }
                try {
                    checkFile(file);
                    // Reuse the untouched starter row instead of leaving a blank row in the batch.
                    const row = state.rows.length === 1 && !state.rows[0].dirty && !state.rows[0].persisted ? state.rows[0] : newRow();
                    Object.assign(row, {title:file.name.replace(/\.[^.]+$/,''), file, preview:URL.createObjectURL(file), dirty:true});
                    if (!state.rows.includes(row)) state.rows.push(row);
                } catch(error) { invalid.push(error.message); }
            }
            event.target.value = '';
            render();
            feedback(invalid.length ? invalid.join(' ') : 'Gambar sudah ditambahkan. Klik Isi detail untuk melengkapi tiap baris, lalu Simpan draf atau Publish semua.', Boolean(invalid.length));
        });

        document.getElementById('batch-photo').addEventListener('change', event => {
            const file = event.target.files[0];
            if (!file) return;
            try {
                checkFile(file); workingFile = file; clearWorkingUrl();
                workingUrl = URL.createObjectURL(file);
                document.getElementById('batch-photo-preview').src = workingUrl;
                document.getElementById('batch-row-feedback').textContent = '';
            } catch(error) { document.getElementById('batch-row-feedback').textContent = error.message; event.target.value = ''; }
        });
        dialog.querySelector('[data-batch-preview]').addEventListener('click',()=>showImage(document.getElementById('batch-photo-preview').src, 'Preview gambar'));
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (state.busy) return;
            const row = state.rows.find(row=>row.id === editingId);
            fields.forEach(key => row[key] = form.elements[key].value.trim());
            if (row.preview) URL.revokeObjectURL(row.preview);
            row.file = workingFile;
            row.preview = workingFile ? URL.createObjectURL(workingFile) : null;
            row.dirty = true;
            run(async()=>{ await saveOne(row); state.metadataDirty=false; closeDialog(dialog); feedback('Detail item tersimpan sebagai draf.'); });
        });
        title.addEventListener('input',()=>{state.metadataDirty=true; render();});
        form.addEventListener('input',()=>{state.modalDirty=true;});
        form.addEventListener('change',()=>{state.modalDirty=true;});
        dialog.addEventListener('close',()=>{clearWorkingUrl(); state.modalDirty=false; render();});
        document.getElementById('batch-remove-confirm').addEventListener('click',()=>run(async()=>{
            const row = state.rows.find(row=>row.id === removingId);
            if (!row) return;
            if (row.persisted) {
                const data = new FormData(); data.append('version',state.version);
                const result = await request(`/owner/drafts/${state.batch}/rows/${row.id}`,data,'DELETE');
                state.version = result.version;
            }
            if (row.preview) URL.revokeObjectURL(row.preview);
            state.rows = state.rows.filter(item=>item.id !== row.id);
            closeDialog(document.getElementById('batch-remove-dialog'));
            feedback('Baris dihapus dari draf.');
        }));
        document.getElementById('batch-publish-confirm').addEventListener('click',()=>run(async()=>{
            closeDialog(document.getElementById('batch-publish-dialog'));
            await saveAll();
            feedback('Mempublish semua item…');
            const data = new FormData(); data.append('version',state.version);
            const result = await request(`/owner/drafts/${state.batch}/publish`,data);
            state.leaving = true;
            location.assign(result.redirect);
        }));
        state.askLeave = url => {
            if (state.busy) { feedback('Penyimpanan masih berjalan. Tunggu sampai selesai dahulu.',true); return; }
            leaveUrl = url;
            document.getElementById('batch-leave-dialog').showModal();
        };
        document.getElementById('batch-leave-confirm').addEventListener('click',()=>{state.leaving=true; location.assign(leaveUrl);});
        // These dialogs can also arrive through browser back/forward navigation.
        document.querySelectorAll('#batch-row-dialog,#batch-remove-dialog,#batch-publish-dialog,#batch-leave-dialog').forEach(node=>{
            node.addEventListener('cancel',event=>{event.preventDefault(); closeDialog(node);});
            node.addEventListener('click',event=>{const r=node.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom) closeDialog(node);});
        });
        if (!state.rows.length) { const row=newRow(); row.dirty=false; state.rows.push(row); }
        render();
    }

    function showImage(src, title) {
        const image=document.getElementById('owner-image-preview');
        image.src=src; image.alt=title;
        document.getElementById('owner-preview-dialog').showModal();
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-owner-preview]');
        if (button) showImage(button.dataset.ownerPreview,button.dataset.imageTitle || 'Preview gambar');
    });
    document.addEventListener('click',event=>{
        const link=event.target.closest('a[href]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || link.target==='_blank' || event.button!==0) return;
        if (workspace?.root.isConnected && !workspace.leaving && (workspace.busy || workspace.hasChanges())) {
            event.preventDefault(); event.stopImmediatePropagation(); workspace.askLeave(link.href);
        }
    },true);
    window.addEventListener('beforeunload',event=>{
        if (workspace?.root.isConnected && !workspace.leaving && (workspace.busy || workspace.hasChanges())) { event.preventDefault(); event.returnValue=''; }
    });
    document.addEventListener('jnjm:navigated',init);
    init();
})();
