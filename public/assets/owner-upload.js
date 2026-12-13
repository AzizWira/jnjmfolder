(() => {
    let workspace;
    const fields = ['title', 'member', 'era_id', 'category', 'benefit', 'description'];
    const placeholder = '/assets/brand/day.svg';
    const escape = (value) => {
        const node = document.createElement('span');
        node.textContent = value ?? '';
        return node.innerHTML.replace(/"/g, '&quot;');
    };
    const errorMessage = (data) => Object.values(data.errors || {}).flat().join(' ') || data.message || 'Your changes could not be saved. Please try again.';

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
                <td>${index+1}</td><td><button type="button" class="batch-thumbnail" data-batch-action="preview" data-row="${row.id}" aria-label="Enlarge image row ${index+1}" ${row.image || row.file ? '' : 'disabled'}><img src="${escape(source(row))}" alt="Preview row ${index+1}" width="44" height="68"></button></td>
                <td><button type="button" class="batch-title-button" data-batch-action="edit" data-row="${row.id}">${escape(row.title || 'Untitled item')}</button><small>${escape(row.member || 'Choose a member')} · ${escape(row.description ? row.description.slice(0,70) : 'No description yet')}</small></td>
                <td>${escape(row.category || 'Not selected')}<small>${escape(row.benefit || 'Choose a benefit')}</small></td>
                <td><span class="tag">${row.dirty || !row.persisted ? 'Not saved' : 'Draft saved'}</span><small>${ready(row) ? 'Ready to publish' : 'Incomplete details'}</small></td>
                <td><div class="inline-actions"><button type="button" class="quiet-link" data-batch-action="edit" data-row="${row.id}">${row.persisted ? 'Edit details' : 'Fill in details'}</button><button type="button" class="text-button danger-text" data-batch-action="remove" data-row="${row.id}">Delete</button></div></td></tr>`).join('');
            document.getElementById('batch-count').textContent = `${state.rows.length} item · ${state.rows.filter(ready).length} ready`;
            document.getElementById('batch-save-state').textContent = hasChanges() ? 'Unsaved changes' : state.rows.some(row=>row.persisted) ? 'Draft saved to your account' : 'Start with one row';
            root.querySelector('[data-batch-action="add"]').disabled = state.rows.length >= 50;
            const migrate = root.querySelector('[data-local-import]');
            if (migrate) migrate.disabled = state.busy || hasChanges();
        }

        async function request(url, data, method = 'POST') {
            // PHP does not parse multipart bodies for native DELETE requests.
            if (method === 'DELETE') { data.append('_method', 'DELETE'); method = 'POST'; }
            const response = await fetch(url, {method, body:data, headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
            const result = await response.json().catch(()=>({}));
            if (!response.ok) throw new Error(response.status === 419 || response.status === 401 ? 'Your session expired. Sign in in another tab, then try saving again. Keep this page open.' : response.status >= 500 ? 'The server could not save your changes. Try again; previously saved rows are safe.' : errorMessage(result));
            return result;
        }

        async function saveOne(row) {
            const data = new FormData();
            fields.forEach(key => data.append(key, row[key] || ''));
            data.append('position', state.rows.indexOf(row));
            data.append('version', state.version);
            data.append('batch_title', title.value.trim() || 'Upload images');
            if (row.file) data.append('photo', row.file);
            const result = await request(`/owner/drafts/${state.batch}/rows/${row.id}`, data);
            if (row.preview) URL.revokeObjectURL(row.preview);
            Object.assign(row, result.row, {file:null, preview:null, dirty:false, persisted:true});
            state.version = result.version;
            history.replaceState({}, '', `/owner/drafts/${state.batch}`);
        }

        async function saveAll() {
            if (!state.rows.length) throw new Error('Add at least one row to save a draft.');
            const pending = state.rows.filter(row => row.dirty || !row.persisted || state.metadataDirty);
            for (let i=0;i<pending.length;i++) {
                feedback(`Saving draft ${i+1} of ${pending.length}… Keep this page open.`);
                await saveOne(pending[i]);
            }
            state.metadataDirty = false;
            render();
            feedback('The draft and its images are saved. Continue later from the drafts list.');
        }

        async function run(task) {
            if (state.busy) return;
            state.busy = true;
            const controls = [...root.querySelectorAll('button,input'), ...dialog.querySelectorAll('button,input,select,textarea')];
            const disabled = controls.map(control=>control.disabled);
            controls.forEach(control=>control.disabled=true);
            root.setAttribute('aria-busy','true');
            try { await task(); }
            catch(error) { feedback(error.message || 'The connection was interrupted. Try saving again.', true); document.getElementById('batch-row-feedback').textContent = error.message || 'The connection was interrupted. Please try again.'; }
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
            fields.forEach(key => setFormValue(form.elements[key], row[key] ?? defaults[key]));
            document.getElementById('batch-photo').value = '';
            document.getElementById('batch-photo-preview').src = source(row);
            document.getElementById('batch-row-title').textContent = `Detail item · Row ${state.rows.indexOf(row)+1}`;
            document.getElementById('batch-row-feedback').textContent = '';
            dialog.showModal();
        }

        function checkFile(file) {
            if (file.size > 8*1024*1024) throw new Error(`${file.name}: exceeds 8 MB.`);
            if (!/\.(jpe?g|png|webp)$/i.test(file.name)) throw new Error(`${file.name}: use JPG, PNG, or WebP.`);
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
            if (action === 'preview') showImage(source(row), row.title || 'Image preview');
            if (action === 'save') run(saveAll);
            if (action === 'remove') {
                removingId = row.id;
                document.getElementById('batch-remove-copy').textContent = `${row.title || 'This row'} will be removed from the draft. Images not used elsewhere will also be removed from storage.`;
                document.getElementById('batch-remove-dialog').showModal();
            }
            if (action === 'publish') {
                const incomplete = state.rows.map((row,index)=>ready(row) ? null : index+1).filter(Boolean);
                if (!state.rows.length || incomplete.length) {
                    feedback(incomplete.length ? `Complete rows ${incomplete.join(', ')} first. You can still save the incomplete draft.` : 'Add an item before publishing.', true);
                    return;
                }
                document.getElementById('batch-publish-copy').textContent = `${state.rows.length} items will appear in Gallery for visitors to browse. All changes will be saved first.`;
                document.getElementById('batch-publish-dialog').showModal();
            }
        });

        document.getElementById('batch-files').addEventListener('change', event => {
            const files = [...event.target.files];
            const invalid = [];
            for (const file of files) {
                if (state.rows.length >= 50) { invalid.push('Up to 50 rows per draft.'); break; }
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
            feedback(invalid.length ? invalid.join(' ') : 'Images were added. Open each row to complete its details, then save the draft or publish all items.', Boolean(invalid.length));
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
        dialog.querySelector('[data-batch-preview]').addEventListener('click',()=>showImage(document.getElementById('batch-photo-preview').src, 'Image preview'));
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (state.busy) return;
            const row = state.rows.find(row=>row.id === editingId);
            fields.forEach(key => row[key] = form.elements[key].value.trim());
            if (row.preview) URL.revokeObjectURL(row.preview);
            row.file = workingFile;
            row.preview = workingFile ? URL.createObjectURL(workingFile) : null;
            row.dirty = true;
            run(async()=>{ await saveOne(row); state.metadataDirty=false; closeDialog(dialog); feedback('Item details were saved as a draft.'); });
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
            feedback('The row was removed from the draft.');
        }));
        document.getElementById('batch-publish-confirm').addEventListener('click',()=>run(async()=>{
            closeDialog(document.getElementById('batch-publish-dialog'));
            await saveAll();
            feedback('Publishing all items…');
            const data = new FormData(); data.append('version',state.version);
            const result = await request(`/owner/drafts/${state.batch}/publish`,data);
            state.leaving = true;
            location.assign(result.redirect);
        }));
        state.askLeave = url => {
            if (state.busy) { feedback('Saving is still in progress. Please wait until it finishes.',true); return; }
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
        if (button) showImage(button.dataset.ownerPreview,button.dataset.imageTitle || 'Image preview');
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
