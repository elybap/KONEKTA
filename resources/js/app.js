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

    // ── Workspace drawer (hamburger beside profile chip) ──────────────
    const workspaceBtn      = document.getElementById('workspace-menu-btn');
    const workspaceDrawer   = document.getElementById('workspace-drawer');
    const workspaceBackdrop = document.getElementById('workspace-drawer-backdrop');
    const workspaceClose    = document.getElementById('workspace-drawer-close');

    const openWorkspaceDrawer = () => {
        workspaceDrawer?.classList.add('is-open');
        workspaceBackdrop?.classList.add('is-open');
        workspaceBtn?.setAttribute('aria-expanded','true');
        workspaceDrawer?.setAttribute('aria-hidden','false');
        workspaceClose?.focus();
    };
    const closeWorkspaceDrawer = () => {
        workspaceDrawer?.classList.remove('is-open');
        workspaceBackdrop?.classList.remove('is-open');
        workspaceBtn?.setAttribute('aria-expanded','false');
        workspaceDrawer?.setAttribute('aria-hidden','true');
        workspaceBtn?.focus();
    };

    workspaceBtn?.addEventListener('click', openWorkspaceDrawer);
    workspaceClose?.addEventListener('click', closeWorkspaceDrawer);
    workspaceBackdrop?.addEventListener('click', closeWorkspaceDrawer);

    // Close drawer on Escape
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && workspaceDrawer?.classList.contains('is-open')) {
            closeWorkspaceDrawer();
        }
    });

    const notification=document.querySelector('.notification-button');
    const panel=document.getElementById('notification-panel');
    notification?.addEventListener('click',()=>{const open=panel.classList.toggle('open');notification.setAttribute('aria-expanded',String(open));});
    document.addEventListener('click',(event)=>{if(panel&&!panel.contains(event.target)&&!notification?.contains(event.target)){panel.classList.remove('open');notification?.setAttribute('aria-expanded','false')}});

    document.querySelectorAll('[data-toast]').forEach((toast)=>{
        const dismiss=()=>toast.remove();
        toast.querySelector('.toast-close')?.addEventListener('click',dismiss);
        setTimeout(dismiss,5000);
    });

    const fullscreenButtons=document.querySelectorAll('[data-fullscreen-target]');
    fullscreenButtons.forEach((button)=>{
        button.addEventListener('click',async()=>{
            const target=document.getElementById(button.dataset.fullscreenTarget);
            const fallback=button.dataset.fullscreenFallback;
            try{
                if(target?.requestFullscreen){await target.requestFullscreen();return;}
            }catch(error){/* Fall back to the browser's PDF viewer. */}
            if(fallback)window.open(fallback,'_blank','noopener');
        });
    });
    document.addEventListener('fullscreenchange',()=>{
        fullscreenButtons.forEach((button)=>{
            button.textContent=document.fullscreenElement?.id===button.dataset.fullscreenTarget?'Exit full screen':'Open full screen';
        });
    });

    const showToast=(message,{actionLabel=null,actionHref=null,onAction=null}={})=>{
        document.getElementById('live-toast')?.remove();
        const toast=document.createElement('div');
        toast.id='live-toast';toast.className='toast toast-error';toast.setAttribute('role','alert');toast.setAttribute('aria-live','assertive');
        const text=document.createElement('span');text.textContent=message;toast.append(text);
        if(actionLabel&&actionHref){const link=document.createElement('a');link.className='button button-accent button-small';link.href=actionHref;link.textContent=actionLabel;toast.append(link)}
        if(actionLabel&&onAction){const action=document.createElement('button');action.className='button button-accent button-small';action.type='button';action.textContent=actionLabel;action.addEventListener('click',onAction);toast.append(action)}
        const close=document.createElement('button');close.className='toast-close';close.type='button';close.setAttribute('aria-label','Dismiss');close.textContent='close';close.addEventListener('click',()=>toast.remove());toast.append(close);
        document.body.append(toast);setTimeout(()=>toast.remove(),7000);
    };

    const clearFormLoading=(form)=>{
        const button=form.querySelector('[type="submit"]');
        if(!button)return;
        button.disabled=false;
        button.classList.remove('button-loading');
        button.querySelectorAll('.spinner').forEach((spinner)=>spinner.remove());
        form.classList.remove('is-submitting');
    };

    // Clear any pending submit state left over from a previous navigation.
    document.querySelectorAll('form').forEach((form)=>{
        if(form.classList.contains('is-submitting')||form.querySelector('.button-loading'))clearFormLoading(form);
    });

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
    const maxFileSizeMB = window.KONEKTA_CONFIG?.resourceMaxKB ? window.KONEKTA_CONFIG.resourceMaxKB / 1024 : 4;
    fileInput?.addEventListener('change',()=>{const file=fileInput.files?.[0];if(!file){fileHint&&(fileHint.textContent='');return;}const mb=(file.size/1024/1024).toFixed(2);const limitBytes = window.KONEKTA_CONFIG?.resourceMaxKB ? window.KONEKTA_CONFIG.resourceMaxKB * 1024 : 4*1024*1024;fileHint&&(fileHint.textContent=`${file.name} · ${mb} MB${file.size>limitBytes?' · exceeds '+maxFileSizeMB+' MB limit':''}`)});

    document.querySelectorAll('.love-toggle-form').forEach((form)=>{
        form.addEventListener('submit',async (event)=>{
            event.preventDefault();
            const button=form.querySelector('.heart-button');
            const countEl=form.querySelector('.heart-count');
            if(!button||button.disabled)return;
            const wasLoved=button.getAttribute('aria-pressed')==='true';
            const oldCount=Number(countEl?.textContent||0);
            const wasDisabled=button.disabled;
            const token=form.querySelector('[name=_token]')?.value;
            const setLoved=(loved,count)=>{
                button.classList.toggle('is-loved',loved);button.setAttribute('aria-pressed',String(loved));
                if(countEl&&count!==undefined)countEl.textContent=String(count);
            };

            button.classList.toggle('is-loved',!wasLoved);
            button.setAttribute('aria-pressed',String(!wasLoved));
            if(countEl)countEl.textContent=String(Math.max(0,oldCount+(wasLoved?-1:1)));
            button.classList.add('just-loved');setTimeout(()=>button.classList.remove('just-loved'),1050);
            button.disabled=true;button.setAttribute('aria-busy','true');
            try{
                const response=await fetch(form.action,{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':token||'','X-Requested-With':'XMLHttpRequest'},body:new FormData(form)});
                const data=await response.json().catch(()=>({}));
                if(!response.ok){
                    setLoved(wasLoved,oldCount);
                    if(response.status===401){showToast('Log in to send hearts.',{actionLabel:'Log in',actionHref:form.dataset.loginUrl})}
                    else if(response.status===403){
                        showToast('Verify your email to send hearts.',{actionLabel:'Resend verification',onAction:async (action)=>{
                            action.disabled=true;
                            try{
                                const body=new FormData();body.append('_token',token||'');
                                const resend=await fetch(form.dataset.resendUrl,{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':token||'','X-Requested-With':'XMLHttpRequest'},body});
                                showToast(resend.ok?'Verification email sent. Check your inbox and spam folder.':resend.status===429?'Please wait before requesting another verification email.':'Could not resend the verification email.');
                            }catch(error){showToast('Could not connect to resend the verification email.')}
                            finally{action.disabled=false}
                        }});
                    }else{showToast(data.message||'Your heart could not be saved. Please try again.')}
                    return;
                }

                setLoved(Boolean(data.loved),data.count);
                if(data.owner_love_count!==undefined&&form.dataset.ownerId){
                    document.querySelectorAll(`.profile-page[data-profile-id="${CSS.escape(form.dataset.ownerId)}"] [data-profile-love-count]`).forEach((count)=>count.textContent=String(data.owner_love_count));
                }
            }catch(error){
                setLoved(wasLoved,oldCount);showToast('Could not connect. Your heart was not saved.');
            }finally{
                button.disabled=wasDisabled;button.removeAttribute('aria-busy');
            }
        });
    });

    document.querySelectorAll('dialog').forEach((dialog)=>{
        dialog.addEventListener('click',(event)=>{if(event.target===dialog)dialog.close();});
        dialog.addEventListener('close',()=>dialog.classList.remove('dialog-open','drawer-open'));
        dialog.addEventListener('cancel',(event)=>{dialog.classList.remove('dialog-open','drawer-open');});
    });
});
