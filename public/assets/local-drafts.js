(() => {
    const fields = ['title', 'member', 'era_id', 'category', 'benefit', 'description'];
    const placeholder = '/assets/brand/day.svg';
    let active, database, listRoot;
    const html = value => { const el=document.createElement('span'); el.textContent=value ?? ''; return el.innerHTML.replace(/"/g,'&quot;'); };
    const uuid = value => /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(value || '');
    const key = (owner,id) => `${owner}:${id}`;
    const activeKey = owner => `jnjm-local-draft:${owner}`;
    const localError = error => error?.message === 'DRAFT_CONFLICT' ? 'This draft changed in another tab. Reopen it before continuing to avoid overwriting changes.' : 'Your draft could not be saved: browser storage is unavailable or full. Keep this page open, free up device space, and try again.';

    function db() {
        if (!database) database=new Promise((resolve,reject)=>{
            const request=indexedDB.open('jnjm-local-drafts',1);
            request.onupgradeneeded=()=>{ const store=request.result.createObjectStore('drafts',{keyPath:'key'}); store.createIndex('owner','owner'); };
            request.onsuccess=()=>{request.result.onversionchange=()=>{request.result.close();database=null;};resolve(request.result);};
            request.onerror=()=>{database=null;reject(request.error);};
            request.onblocked=()=>reject(new Error('Database blocked'));
        });
        return database;
    }
    async function read(owner,id) {
        const connection=await db();
        return new Promise((resolve,reject)=>{ const r=connection.transaction('drafts').objectStore('drafts').get(key(owner,id));r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error); });
    }
    async function write(draft,expected) {
        const connection=await db();
        return new Promise((resolve,reject)=>{
            const transaction=connection.transaction('drafts','readwrite');
            const store=transaction.objectStore('drafts'); let failure;
            const request=store.get(draft.key);
            request.onsuccess=()=>{
                if ((request.result?.localVersion || 0)!==expected) {failure=new Error('DRAFT_CONFLICT');transaction.abort();return;}
                store.put({...draft,localVersion:expected+1});
            };
            transaction.oncomplete=()=>resolve(expected+1);
            transaction.onabort=transaction.onerror=()=>reject(failure || transaction.error || new Error('Local save failed'));
        });
    }
    async function erase(owner,id) {
        const connection=await db();
        await new Promise((resolve,reject)=>{const t=connection.transaction('drafts','readwrite');t.objectStore('drafts').delete(key(owner,id));t.oncomplete=resolve;t.onabort=t.onerror=()=>reject(t.error);});
        try { if(localStorage.getItem(activeKey(owner))===id)localStorage.removeItem(activeKey(owner)); } catch(_) {}
    }
    async function all(owner) {
        const connection=await db();
        return new Promise((resolve,reject)=>{const r=connection.transaction('drafts').objectStore('drafts').index('owner').getAll(owner);r.onsuccess=()=>resolve(r.result.sort((a,b)=>b.updated-a.updated));r.onerror=()=>reject(r.error);});
    }
    async function api(url,data,method='POST') {
        const headers={Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content};
        if (!(data instanceof FormData)) {headers['Content-Type']='application/json';data=JSON.stringify(data);}
        const response=await fetch(url,{method,body:data,headers});
        const result=await response.json().catch(()=>({}));
        if(!response.ok)throw new Error(response.status===401 || response.status===419 ? 'Your session expired. Sign in in another tab and try publishing again. Your local draft is still here.' : response.status>=500 ? 'The server could not process this request. Your local draft is safe; try again later.' : Object.values(result.errors || {}).flat().join(' ') || result.message || 'The request failed. Please try again.');
        return result;
    }
    function showImage(source,title) {const image=document.getElementById('owner-image-preview');image.src=source;image.alt=title;document.getElementById('owner-preview-dialog').showModal();}

    async function initEditor() {
        const root=document.getElementById('batch-editor');
        if(!root || root.dataset.legacy==='1' || active?.root===root)return;
        const owner=root.dataset.owner, form=document.getElementById('batch-row-form'), dialog=document.getElementById('batch-row-dialog'), title=document.getElementById('batch-title');
        const defaults=Object.fromEntries(fields.map(name=>[name,form.elements[name].value]));
        const state=active={root,owner,id:root.dataset.batchId,rows:[],localVersion:0,revision:0,saved:0,saving:null,saveFailed:false,busy:false,contentRevision:crypto.randomUUID()};
        let editing,removing,leaveUrl;
        const feedback=(message,error=false)=>{if(!root.isConnected)return;const el=document.getElementById('batch-feedback');el.textContent=message;el.classList.toggle('error',error);};
        const ready=row=>['title','member','era_id','category','benefit'].every(name=>String(row[name]||'').trim()) && Boolean(row.file);
        const fresh=()=>({...defaults,id:crypto.randomUUID(),title:'',file:null});
        const source=row=>row.preview || placeholder;
        const preview=row=>{if(row.preview)URL.revokeObjectURL(row.preview);row.preview=row.file?URL.createObjectURL(row.file):null;};
        const snapshot=()=>({key:key(owner,state.id),owner,id:state.id,contentRevision:state.contentRevision,title:title.value.trim()||'Upload images',updated:Date.now(),rows:state.rows.map(row=>({...Object.fromEntries(fields.map(name=>[name,row[name]||''])),id:row.id,file:row.file||null}))});

        function render() {
            if(!root.isConnected)return;
            document.getElementById('batch-rows').innerHTML=state.rows.map((row,index)=>`<tr><td>${index+1}</td><td><button type="button" class="batch-thumbnail" data-batch-action="preview" data-row="${row.id}" aria-label="Enlarge image row ${index+1}" ${row.file?'':'disabled'}><img src="${html(source(row))}" alt="Preview row ${index+1}" width="44" height="68"></button></td><td><button type="button" class="batch-title-button" data-batch-action="edit" data-row="${row.id}">${html(row.title||'Untitled item')}</button><small>${html(row.member||'Choose a member')} · ${html(row.description?.slice(0,70)||'No description yet')}</small></td><td>${html(row.category||'Not selected')}<small>${html(row.benefit||'Choose a benefit')}</small></td><td><span class="tag">Device draft</span><small>${ready(row)?'Ready to publish':'Incomplete details'}</small></td><td><div class="inline-actions"><button type="button" class="quiet-link" data-batch-action="edit" data-row="${row.id}">Edit details</button><button type="button" class="text-button danger-text" data-batch-action="remove" data-row="${row.id}">Delete</button></div></td></tr>`).join('');
            document.getElementById('batch-count').textContent=`${state.rows.length} item · ${state.rows.filter(ready).length} ready`;
            document.getElementById('batch-save-state').textContent=state.saveFailed?'Device save failed':state.saved<state.revision?'Saving on this device…':'Saved automatically on this device';
            root.querySelector('[data-batch-action="add"]').disabled=state.busy || state.rows.length>=50;
        }
        function save() {
            if(state.saving)return state.saving;
            state.saving=(async()=>{
                try {
                    while(state.saved<state.revision) {
                        const revision=state.revision;
                        state.localVersion=await write(snapshot(),state.localVersion);
                        state.saved=revision;state.saveFailed=false;
                        try{localStorage.setItem(activeKey(owner),state.id);}catch(_){}
                    }
                }catch(error){state.saveFailed=true;feedback(localError(error),true);throw error;}
                finally{state.saving=null;render();}
            })();
            return state.saving;
        }
        function changed() {state.revision++;state.contentRevision=crypto.randomUUID();render();save().catch(()=>{});}
        state.pending=()=>state.busy || state.saved<state.revision || state.saveFailed;
        state.askLeave=url=>{leaveUrl=url;document.getElementById('batch-leave-dialog').showModal();};
        state.flush=save;
        function capture() {
            const row=state.rows.find(row=>row.id===editing);
            if(!row || state.busy)return;
            fields.forEach(name=>row[name]=form.elements[name].value);
            changed();
        }
        function openRow(row) {
            editing=row.id;
            fields.forEach(name=>setFormValue(form.elements[name],row[name]??defaults[name]));
            document.getElementById('batch-photo').value='';
            document.getElementById('batch-photo-preview').src=source(row);
            document.getElementById('batch-row-title').textContent=`Detail item · Row ${state.rows.indexOf(row)+1}`;
            document.getElementById('batch-row-feedback').textContent='';
            dialog.showModal();
        }
        const check=file=>{if(file.size>8*1024*1024)throw new Error(`${file.name}: exceeds 8 MB.`);if(!/\.(png|webp|jpe?g)$/i.test(file.name))throw new Error('Use JPG, PNG, or WebP.');};
        async function run(task) {
            if(state.busy)return;state.busy=true;
            const controls=[...root.querySelectorAll('button,input'),...dialog.querySelectorAll('button,input,select,textarea')];
            const original=controls.map(el=>el.disabled);controls.forEach(el=>el.disabled=true);
            try{await task();}catch(error){feedback(error.message||'The action failed. Your local draft is still here.',true);}
            finally{state.busy=false;controls.forEach((el,i)=>el.disabled=original[i]);render();}
        }
        root.addEventListener('click',event=>{
            const button=event.target.closest('[data-batch-action]');if(!button||state.busy)return;
            const row=state.rows.find(row=>row.id===button.dataset.row);
            switch(button.dataset.batchAction) {
                case 'add':if(state.rows.length>=50)return;const added=fresh();state.rows.push(added);changed();openRow(added);break;
                case 'pick':document.getElementById('batch-files').click();break;
                case 'edit':openRow(row);break;
                case 'preview':showImage(source(row),row.title||'Image preview');break;
                case 'remove':removing=row.id;document.getElementById('batch-remove-copy').textContent=`${row.title||'This row'} will be removed from this device draft. Published items will stay unchanged.`;document.getElementById('batch-remove-dialog').showModal();break;
                case 'publish':
                    const missing=state.rows.map((row,i)=>ready(row)?null:i+1).filter(Boolean);
                    if(!state.rows.length||missing.length){feedback(missing.length?`Complete rows ${missing.join(', ')} before publishing. Your draft is saved automatically on this device.`:'Add an item before publishing.',true);return;}
                    document.getElementById('batch-publish-copy').textContent=`${state.rows.length} new items will be uploaded and published to Gallery. The local draft is removed only after a successful publish.`;
                    document.getElementById('batch-publish-dialog').showModal();break;
            }
        });
        title.addEventListener('input',changed);
        form.addEventListener('input',capture);
        form.addEventListener('change',event=>{if(event.target.id!=='batch-photo')capture();});
        form.addEventListener('submit',event=>{event.preventDefault();capture();save().then(()=>closeDialog(dialog)).catch(()=>{document.getElementById('batch-row-feedback').textContent='Your draft has not been saved. Check your browser storage.';});});
        document.getElementById('batch-photo').addEventListener('change',event=>{
            const file=event.target.files[0];if(!file)return;
            try{check(file);const row=state.rows.find(row=>row.id===editing);row.file=file;preview(row);document.getElementById('batch-photo-preview').src=source(row);document.getElementById('batch-row-feedback').textContent='';changed();}catch(error){document.getElementById('batch-row-feedback').textContent=error.message;}
        });
        dialog.querySelector('[data-batch-preview]').addEventListener('click',()=>showImage(document.getElementById('batch-photo-preview').src,'Image preview'));
        document.getElementById('batch-files').addEventListener('change',event=>{
            const errors=[];
            for(const file of event.target.files){
                if(state.rows.length>=50){errors.push('Up to 50 items per draft.');break;}
                try{check(file);let row=state.rows.length===1&&!state.rows[0].file&&!state.rows[0].title?state.rows[0]:fresh();row.file=file;row.title=file.name.replace(/\.[^.]+$/,'').slice(0,150);preview(row);if(!state.rows.includes(row))state.rows.push(row);}catch(error){errors.push(error.message);}
            }
            event.target.value='';changed();feedback(errors.join(' ')||'Images are saved automatically on this device. Complete the details before publishing.',Boolean(errors.length));
        });
        document.getElementById('batch-remove-confirm').addEventListener('click',()=>run(async()=>{
            const row=state.rows.find(row=>row.id===removing);if(!row)return;
            const previous=state.rows;state.rows=state.rows.filter(row=>row.id!==removing);state.revision++;state.contentRevision=crypto.randomUUID();
            try{await save();if(row.preview)URL.revokeObjectURL(row.preview);closeDialog(document.getElementById('batch-remove-dialog'));feedback('The row was removed from this device draft.');}
            catch(error){state.rows=previous;state.revision++;throw new Error(localError(error));}
        }));
        document.getElementById('batch-publish-confirm').addEventListener('click',()=>run(async()=>{
            closeDialog(document.getElementById('batch-publish-dialog'));
            await save();
            let completed=false;
            try {
                const prepared=await api(`/owner/uploads/${state.id}/prepare`,{title:title.value.trim()||'Upload images',revision:state.contentRevision});
                if(prepared.published){completed=true;await erase(owner,state.id);state.saved=state.revision;state.saveFailed=false;state.leaving=true;location.assign(prepared.redirect);return;}
                let version=prepared.version;
                for(let index=0;index<state.rows.length;index++){
                    const row=state.rows[index];feedback(`Uploading ${index+1} of ${state.rows.length}…`);
                    const data=new FormData();fields.forEach(name=>data.append(name,row[name]||''));
                    data.append('position',index);data.append('version',version);data.append('batch_title',title.value.trim()||'Upload images');data.append('temporary','1');
                    data.append('photo',row.file,row.file.name||'image.webp');
                    const result=await api(`/owner/drafts/${state.id}/rows/${row.id}`,data);version=result.version;
                }
                feedback('Publishing all items…');
                const result=await api(`/owner/drafts/${state.id}/publish`,{version});
                completed=true;await erase(owner,state.id);state.saved=state.revision;state.saveFailed=false;state.leaving=true;location.assign(result.redirect);
            } catch(error) {
                if(!completed)await api(`/owner/uploads/${state.id}`,{},'DELETE').catch(()=>{});
                throw error;
            }
        }));
        document.getElementById('batch-leave-confirm').addEventListener('click',()=>{state.leaving=true;location.assign(leaveUrl);});
        // The global script attaches these on full loads; also support AJAX history restores.
        document.querySelectorAll('#batch-row-dialog,#batch-remove-dialog,#batch-publish-dialog,#batch-leave-dialog').forEach(node=>{
            node.addEventListener('cancel',event=>{event.preventDefault();closeDialog(node);});
            node.addEventListener('click',event=>{const r=node.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)closeDialog(node);});
        });
        try {
            const params=new URLSearchParams(location.search);let id=params.get('local');
            if(!id&&params.get('new')!=='1')try{id=localStorage.getItem(activeKey(owner));}catch(_){}
            const stored=uuid(id)?await read(owner,id):null;
            if(stored){state.id=stored.id;state.localVersion=stored.localVersion;state.contentRevision=stored.contentRevision||state.contentRevision;state.rows=stored.rows;title.value=stored.title;state.rows.forEach(preview);}
            else state.rows=[fresh()];
            history.replaceState({},'',`/owner/items/create?local=${state.id}`);
            if(stored){try{localStorage.setItem(activeKey(owner),state.id);}catch(_){}render();}else changed();
        }catch(error){state.rows=[fresh()];state.saveFailed=true;feedback(localError(error),true);render();}
    }

    async function initList() {
        const root=document.getElementById('local-draft-list');if(!root||listRoot===root)return;listRoot=root;
        const owner=root.dataset.owner,container=document.getElementById('local-draft-rows');let selected;
        async function renderList(){
            try{const drafts=await all(owner);container.innerHTML=drafts.length?drafts.map(draft=>`<article class="draft-list-row"><div><h3>${html(draft.title)}</h3><p class="muted">${draft.rows.length} item · This device · ${html(new Date(draft.updated).toLocaleString('en-GB'))}</p></div><div class="inline-actions"><a class="button button-small button-secondary" href="/owner/items/create?local=${draft.id}">Continue</a><button type="button" class="text-button danger-text" data-local-delete="${draft.id}">Delete local draft</button></div></article>`).join(''):'<p class="studio-empty">There are no drafts on this device yet. Editor changes are saved automatically.</p>';}
            catch(error){container.textContent=localError(error);}
        }
        container.addEventListener('click',async event=>{const button=event.target.closest('[data-local-delete]');if(!button)return;selected=button.dataset.localDelete;const draft=await read(owner,selected);document.getElementById('local-delete-copy').textContent=`${draft?.title||'This draft'} and its images will be removed from this browser. Gallery items will stay unchanged.`;document.getElementById('local-delete-dialog').showModal();});
        document.getElementById('local-delete-confirm').addEventListener('click',async event=>{
            event.target.disabled=true;
            try{await erase(owner,selected);closeDialog(document.getElementById('local-delete-dialog'));await renderList();}catch(error){container.textContent=localError(error);}finally{event.target.disabled=false;}
        });
        await renderList();
    }
    async function importLegacy(button) {
        const root=document.getElementById('batch-editor');button.disabled=true;
        const feedback=document.getElementById('batch-feedback');
        try {
            feedback.textContent='Copying the legacy draft images to this device…';
            const id=crypto.randomUUID(),owner=root.dataset.owner,rows=JSON.parse(document.getElementById('batch-initial').textContent);
            for(const row of rows){
                if(row.image){const response=await fetch(row.image);if(!response.ok)throw new Error('An image could not be copied. The server draft is still safe.');row.file=await response.blob();}
            }
            const draft={id,owner,key:key(owner,id),contentRevision:crypto.randomUUID(),title:document.getElementById('batch-title').value,rows:rows.map(row=>({...Object.fromEntries(fields.map(name=>[name,row[name]||''])),id:row.id,file:row.file||null})),updated:Date.now()};
            await write(draft,0);
            try{await api(`/owner/drafts/${root.dataset.batchId}`,{},'DELETE');}catch(error){feedback.textContent='The local copy is saved, but the legacy server draft could not be removed. Check the local copy before removing the server draft from the list.';button.disabled=false;const link=document.createElement('a');link.href=`/owner/items/create?local=${id}`;link.textContent=' Open local copy';feedback.append(link);return;}
            try{localStorage.setItem(activeKey(owner),id);}catch(_){}
            location.assign(`/owner/items/create?local=${id}`);
        }catch(error){feedback.textContent=error.message||localError(error);feedback.classList.add('error');button.disabled=false;}
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-local-import]');
        if(button){event.preventDefault();document.getElementById('local-import-dialog').showModal();}
        if(event.target.closest('#local-import-confirm')){closeDialog(document.getElementById('local-import-dialog'));importLegacy(document.querySelector('[data-local-import]'));}
    });
    document.addEventListener('click',event=>{
        const link=event.target.closest('a[href]');if(!link||event.ctrlKey||event.metaKey||event.shiftKey||link.target==='_blank'||event.button!==0)return;
        if(active?.root.isConnected&&!active.leaving&&active.pending()) {event.preventDefault();event.stopImmediatePropagation();active.flush().then(()=>{if(!active.busy){active.leaving=true;location.assign(link.href);}else active.askLeave(link.href);}).catch(()=>active.askLeave(link.href));}
    },true);
    window.addEventListener('beforeunload',event=>{if(active?.root.isConnected&&!active.leaving&&active.pending()){event.preventDefault();event.returnValue='';}});
    document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden'&&active?.root.isConnected)active.flush().catch(()=>{});});
    document.addEventListener('jnjm:navigated',()=>{initEditor();initList();});
    initEditor();initList();
})();
