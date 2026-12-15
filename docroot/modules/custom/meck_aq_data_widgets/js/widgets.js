/** Native independent widget enhancements. No external executable dependencies. */
((Drupal, once) => {
  function view(v, command) {
    let [x,y,w,h]=v;
    if(command==='reset')return [0,0,600,360];
    if(command==='in' && w>120){const factor=Math.max(.8,120/w);x+=w*(1-factor)/2;y+=h*(1-factor)/2;w*=factor;h*=factor;}
    if(command==='out' && w<1800){const factor=Math.min(1.2,1800/w);x-=w*(factor-1)/2;y-=h*(factor-1)/2;w*=factor;h*=factor;}
    if(command==='left')x-=w*.2;
    if(command==='right')x+=w*.2;
    if(command==='up')y-=h*.2;
    if(command==='down')y+=h*.2;
    return [x,y,w,h].map((n)=>Math.round(n*10000)/10000);
  }
  Drupal.aqWidgets={view};
  Drupal.behaviors.aqDataWidgets={attach(context){
    once('aq-data-widget','[data-aqw]',context).forEach((root)=>{
      const map=root.querySelector('[data-aqw-map]');
      if(map){
        const svg=map.querySelector('[data-aqw-svg]');let v=[0,0,600,360];
        root.querySelectorAll('[data-map-select]').forEach((button)=>button.addEventListener('click',()=>{
          const x=Number(button.dataset.mapX), y=Number(button.dataset.mapY);
          if(!Number.isFinite(x)||!Number.isFinite(y))return;
          v=[x-150,y-90,300,180];svg.setAttribute('viewBox',v.join(' '));
          root.querySelectorAll('[data-map-marker]').forEach((m)=>m.classList.toggle('aqw__selected',m.getAttribute('data-map-marker')===button.dataset.mapSelect));
          map.querySelector('[data-map-status]').textContent=button.dataset.mapSummary || Drupal.t('Station selected.');
        }));
        root.addEventListener('keydown',(event)=>{
          if(event.key==='Escape' && (map.contains(event.target)||event.target.matches('[data-map-select]'))){
            v=[0,0,600,360];svg.setAttribute('viewBox',v.join(' '));root.querySelectorAll('[data-map-marker]').forEach((m)=>m.classList.remove('aqw__selected'));
            map.querySelector('[data-map-status]').textContent=Drupal.t('Map selection cleared.');
          }
        });
        map.querySelectorAll('[data-map-command]').forEach((button)=>button.addEventListener('click',()=>{
          v=view(v,button.dataset.mapCommand);svg.setAttribute('viewBox',v.join(' '));
          map.querySelector('[data-map-status]').textContent=`${button.textContent.trim()}. Zoom ${Math.round(600/v[2]*100)}%.`;
        }));
      }
      const refresh=root.querySelector('[data-camera-refresh]');
      let image=root.querySelector('[data-camera-image]');
      const fallback=root.querySelector('[data-camera-fallback]');
      if(refresh && image && fallback){
        const status=root.querySelector('[data-camera-status]');
        // 1.1.2: the camera image loads when the widget nears the screen (data-src).
        const source=image.getAttribute('data-src')||image.getAttribute('src');let generation=0,busy=false,started=false;
        refresh.hidden=false;
        const watch=(candidate,initial)=>{
          const id=++generation;let settled=false,timer;
          busy=true;candidate.hidden=true;fallback.hidden=false;
          fallback.textContent=Drupal.t('Loading current visibility image…');
          refresh.setAttribute('aria-disabled','true');
          const valid=()=>candidate.complete && candidate.naturalWidth>0 && candidate.naturalHeight>0;
          const finish=(ok)=>{
            if(settled || id!==generation)return;
            settled=true;clearTimeout(timer);
            candidate.removeEventListener('load',loaded);candidate.removeEventListener('error',failed);
            busy=false;refresh.removeAttribute('aria-disabled');
            candidate.hidden=!ok;fallback.hidden=ok;
            if(ok){
              refresh.textContent=Drupal.t('Refresh image');
              status.textContent=initial?'':Drupal.t('Image refreshed. Source capture time is not verified.');
            }else{
              fallback.textContent=Drupal.t('Current visibility image unavailable');
              refresh.textContent=Drupal.t('Retry image');
              status.textContent=Drupal.t('Camera source could not be displayed. Use Retry image to try again.');
            }
          };
          const loaded=()=>finish(valid());const failed=()=>finish(false);
          candidate.addEventListener('load',loaded);candidate.addEventListener('error',failed);
          timer=setTimeout(failed,10000);
          if(initial && candidate.complete)finish(valid());
        };
        refresh.addEventListener('click',()=>{
          if(busy)return;
          started=true;
          // A separate element isolates late events from a failed/timed-out request.
          const next=document.createElement('img');
          for(const {name,value} of image.attributes)if(name!=='src')next.setAttribute(name,value);
          next.hidden=true;image.replaceWith(next);image=next;
          status.textContent=Drupal.t('Loading camera image…');watch(next,false);
          next.src=source+(source.includes('?')?'&':'?')+'refresh='+Date.now()+'-'+generation;
        });
        const start=()=>{
          if(started)return;
          started=true;
          if(image.getAttribute('src')!==source)image.setAttribute('src',source);
          watch(image,true);
        };
        if('IntersectionObserver' in window){
          const io=new IntersectionObserver((entries)=>{
            if(entries.some((e)=>e.isIntersecting)){io.disconnect();start();}
          },{rootMargin:'300px 0px'});
          io.observe(root);
        }else{
          start();
        }
      }
    });
  }};
})(Drupal,once);
