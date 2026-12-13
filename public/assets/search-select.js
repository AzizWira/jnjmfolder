(() => {
    let serial = 0;
    const widgets = new WeakMap();
    let opened;
    function enhance(select) {
        if (widgets.has(select) || select.multiple || select.dataset.native === 'true') return;
        const wrap = document.createElement('div'); wrap.className = 'search-select';
        const label = select.getAttribute('aria-label') || [...(select.closest('label')?.childNodes || [])].filter(node => node.nodeType === Node.TEXT_NODE).map(node=>node.textContent).join(' ').trim() || select.name || 'Option';
        const id = `search-options-${++serial}`;
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'search-select-trigger'; trigger.setAttribute('role','combobox'); trigger.setAttribute('aria-label',label); trigger.setAttribute('aria-haspopup','listbox'); trigger.setAttribute('aria-controls',id); trigger.setAttribute('aria-expanded','false');
        const caption = document.createElement('span'); trigger.append(caption);
        const chevron = document.createElement('span'); chevron.className = 'select-chevron'; chevron.setAttribute('aria-hidden','true'); trigger.append(chevron);
        const panel = document.createElement('div'); panel.className = 'search-select-panel'; panel.hidden = true;
        const search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Search options…'; search.setAttribute('aria-label',`Search ${label}`); search.autocomplete = 'off';
        const list = document.createElement('div'); list.id=id; list.className='search-select-options'; list.setAttribute('role','listbox'); list.setAttribute('aria-label',label);
        panel.append(search,list); select.before(wrap); wrap.append(select,trigger,panel); select.classList.add('enhanced-native-select'); select.setAttribute('aria-hidden','true'); select.tabIndex=-1;
        function sync() { caption.textContent=select.selectedOptions[0]?.textContent || 'Choose an option'; trigger.disabled=select.disabled; }
        function position() {
            const rect=trigger.getBoundingClientRect(), height=Math.min(300,window.innerHeight-24);
            const above=window.innerHeight-rect.bottom<Math.min(240,height) && rect.top>height;
            panel.style.width=`${Math.min(rect.width,window.innerWidth-24)}px`;
            panel.style.left=`${Math.max(12,Math.min(rect.left,window.innerWidth-rect.width-12))}px`;
            panel.style.top=above?'auto':`${rect.bottom+5}px`;
            panel.style.bottom=above?`${window.innerHeight-rect.top+5}px`:'auto';
            panel.style.maxHeight=`${Math.max(100,Math.min(300,above?rect.top-18:window.innerHeight-rect.bottom-18))}px`;
        }
        function draw() {
            list.replaceChildren(); const term=search.value.toLocaleLowerCase();
            [...select.options].filter(option=>!option.hidden && option.textContent.toLocaleLowerCase().includes(term)).forEach(option=>{
                const button=document.createElement('button'); button.type='button'; button.className='search-select-option'; button.textContent=option.textContent; button.setAttribute('role','option'); button.setAttribute('aria-selected',String(option.selected)); button.disabled=option.disabled; button.tabIndex=-1;
                button.addEventListener('click',()=>{select.value=option.value;select.dispatchEvent(new Event('input',{bubbles:true}));select.dispatchEvent(new Event('change',{bubbles:true}));sync();close();trigger.focus();});
                button.addEventListener('keydown',event=>{
                    const options=[...list.querySelectorAll('button:not(:disabled)')], index=options.indexOf(button);
                    if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();options[(index+(event.key==='ArrowDown'?1:-1)+options.length)%options.length]?.focus();}
                    if(event.key==='Escape'){event.preventDefault();close();trigger.focus();}
                });
                list.append(button);
            });
            if(!list.childElementCount){const empty=document.createElement('p');empty.className='select-empty';empty.textContent='No matching options';list.append(empty);}
        }
        function close(){panel.hidden=true;trigger.setAttribute('aria-expanded','false');if(opened===widget)opened=null;}
        function open(){if(select.disabled)return;opened?.close();panel.hidden=false;trigger.setAttribute('aria-expanded','true');search.value='';draw();position();search.focus();opened=widget;}
        const widget={close,open,sync,wrap,panel,position};widgets.set(select,widget);
        trigger.addEventListener('click',()=>panel.hidden?open():close());
        trigger.addEventListener('keydown',event=>{if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();open();}});
        search.addEventListener('input',draw);
        search.addEventListener('keydown',event=>{if(event.key==='ArrowDown'){event.preventDefault();list.querySelector('button:not(:disabled)')?.focus();}if(event.key==='Escape'){event.preventDefault();close();trigger.focus();}});
        select.addEventListener('change',sync);select.addEventListener('select:sync',sync);
        select.addEventListener('invalid',event=>{event.preventDefault();open();});
        new MutationObserver(()=>{sync();if(!panel.hidden)draw();}).observe(select,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled','selected','label']});
        sync();
    }
    window.setFormValue=(control,value)=>{
        if(control instanceof HTMLSelectElement && value && ![...control.options].some(option=>option.value===String(value))){const option=new Option(`${value} (no longer available)`,value);control.append(option);}
        control.value=value;control.dispatchEvent(new Event('select:sync'));
    };
    function init(){document.querySelectorAll('select').forEach(enhance);}
    document.addEventListener('click',event=>{if(opened&&!opened.wrap.contains(event.target))opened.close();});
    window.addEventListener('resize',()=>opened?.position());
    document.addEventListener('scroll',event=>{if(opened&&!opened.panel.contains(event.target))opened.position();},true);
    document.addEventListener('jnjm:navigated',init);
    new MutationObserver(records=>{if(records.some(record=>[...record.addedNodes].some(node=>node.nodeType===1&&(node.matches?.('select')||node.querySelector?.('select')))))init();}).observe(document.body,{childList:true,subtree:true});
    let removing;
    document.addEventListener('submit',event=>{if(event.target.matches('[data-confirm-option]')){event.preventDefault();removing=event.target;document.getElementById('option-delete-copy').textContent=`Remove “${removing.dataset.optionName}”? Existing items will use the replacement you selected. Used options cannot be removed without a replacement.`;document.getElementById('option-delete-dialog').showModal();}});
    document.addEventListener('click',event=>{if(event.target.closest('#option-delete-confirm')&&removing?.isConnected){event.target.disabled=true;removing.submit();}});
    init();
})();
