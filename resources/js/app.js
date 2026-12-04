document.addEventListener('DOMContentLoaded', () => {
    const loader=document.getElementById('page-loader');
    if(loader){const hide=()=>loader.classList.add('is-hidden');setTimeout(hide,850);window.addEventListener('load',hide,{once:true});}

    const progress=document.getElementById('page-progress');
    if(progress){window.addEventListener('beforeunload',()=>progress.classList.add('is-loading'));}

    const backTop=document.getElementById('back-to-top');
    const updateBackTop=()=>backTop?.classList.toggle('is-visible',window.scrollY>600);
    window.addEventListener('scroll',updateBackTop,{passive:true});updateBackTop();
    backTop?.addEventListener('click',()=>window.scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'}));

    const menu=document.querySelector('.menu-button');
    const nav=document.getElementById('primary-navigation');
    menu?.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});

    const notification=document.querySelector('.notification-button');
    const panel=document.getElementById('notification-panel');
    notification?.addEventListener('click',()=>{const open=panel.classList.toggle('open');notification.setAttribute('aria-expanded',String(open));});
    document.addEventListener('click',(event)=>{if(panel&&!panel.contains(event.target)&&!notification?.contains(event.target)){panel.classList.remove('open');notification?.setAttribute('aria-expanded','false')}});

    document.querySelectorAll('[data-toast]').forEach((toast)=>{
        const dismiss=()=>toast.remove();
        toast.querySelector('.toast-close')?.addEventListener('click',dismiss);
        setTimeout(dismiss,5000);
    });

    const clearFormLoading=(form)=>{
        const button=form.querySelector('[type="submit"]');
        if(!button)return;
        button.disabled=false;
        button.classList.remove('button-loading');
        button.querySelectorAll('.spinner').forEach((spinner)=>spinner.remove());
        form.classList.remove('is-submitting');
    };

    // Browsers may restore a submitted document from the back/forward cache.
    // Clear pending UI before the restored page is shown.
    window.addEventListener('pageshow',()=>{
        document.querySelectorAll('form').forEach((form)=>{
            if(form.classList.contains('is-submitting')||form.querySelector('.button-loading'))clearFormLoading(form);
        });
    });

    document.querySelectorAll('form').forEach((form)=>{
        form.addEventListener('submit',(event)=>{
            // Love forms submit through fetch and manage their own pending state.
            // The generic native-form loader must not disable their button first.
            if(form.matches('.love-toggle-form'))return;
            const button=form.querySelector('[type="submit"]');
            if(!button||button.disabled)return;
            button.disabled=true;button.classList.add('button-loading');
            form.classList.add('is-submitting');
            const label=button.querySelector('.button-label')||button;
            let spinner=label.querySelector('.spinner');
            if(!spinner){spinner=document.createElement('span');spinner.className='spinner';spinner.setAttribute('aria-hidden','true');spinner.hidden=true;label.prepend(spinner)}
            spinner.hidden=false;

            // If another submit listener cancels navigation, restore the control
            // after all listeners have had a chance to call preventDefault().
            queueMicrotask(()=>{if(event.defaultPrevented)clearFormLoading(form)});
        });
    });

    const passwordToggle=document.getElementById('toggle-login-password');
    passwordToggle?.addEventListener('click',()=>{const input=document.getElementById('login-password');if(!input)return;const show=input.type==='password';input.type=show?'text':'password';passwordToggle.setAttribute('aria-label',show?'Hide password':'Show password');passwordToggle.querySelector('.material-symbols-outlined').textContent=show?'visibility_off':'visibility';});

    document.querySelectorAll('textarea[data-description-counter]').forEach((textarea)=>{
        const counter=document.getElementById(textarea.dataset.descriptionCounter+'-count');
        if(!counter)return;
        const update=()=>counter.textContent=String(textarea.value.length);
        textarea.addEventListener('input',update);update();
    });

    const fileInput=document.getElementById('resource-file');
    const fileHint=document.getElementById('file-hint');
    fileInput?.addEventListener('change',()=>{const file=fileInput.files?.[0];if(!file){fileHint&&(fileHint.textContent='');return;}const mb=(file.size/1024/1024).toFixed(2);fileHint&&(fileHint.textContent=`${file.name} · ${mb} MB${file.size>10*1024*1024?' · exceeds 10 MB limit':''}`)});

    document.querySelectorAll('.love-toggle-form').forEach((form)=>{
        form.addEventListener('submit',async (event)=>{
            event.preventDefault();
            const button=form.querySelector('.heart-button');
            const countEl=form.querySelector('.heart-count');
            if(!button||button.disabled)return;
            const wasLoved=button.getAttribute('aria-pressed')==='true';
            const oldCount=Number(countEl?.textContent||0);
            button.classList.toggle('is-loved',!wasLoved);
            button.setAttribute('aria-pressed',String(!wasLoved));
            if(countEl)countEl.textContent=String(Math.max(0,oldCount+(wasLoved?-1:1)));
            button.classList.add('just-loved');setTimeout(()=>button.classList.remove('just-loved'),220);
            try{
                const response=await fetch(form.action,{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':form.querySelector('[name=_token]').value,'X-Requested-With':'XMLHttpRequest'},body:new FormData(form)});
                if(!response.ok)throw new Error('Love request failed');
                const data=await response.json();
                button.classList.toggle('is-loved',data.loved);button.setAttribute('aria-pressed',String(data.loved));if(countEl)countEl.textContent=data.count;
            }catch(error){
                button.classList.toggle('is-loved',wasLoved);button.setAttribute('aria-pressed',String(wasLoved));if(countEl)countEl.textContent=String(oldCount);
            }
        });
    });

    document.querySelectorAll('dialog').forEach((dialog)=>{
        dialog.addEventListener('click',(event)=>{if(event.target===dialog)dialog.close();});
        dialog.addEventListener('close',()=>dialog.classList.remove('dialog-open','drawer-open'));
        dialog.addEventListener('cancel',(event)=>{dialog.classList.remove('dialog-open','drawer-open');});
    });
});
