/** Manual refresh of reading regions only. No polling, cache bypass or camera mutation. */
((Drupal, once) => {
  let pending = null;
  const all = () => [...document.querySelectorAll('[data-aqw-key]')];
  const status = (root, text) => { const node=root.querySelector('[data-aqw-refresh-status]'); if(node)node.textContent=Drupal.t(text); };
  function apply(root, incoming) {
    const content=root.querySelector('[data-aqw-content]');
    if(content){
      if(content.contains(document.activeElement))return false;
      const next=incoming.querySelector('[data-aqw-content]');if(!next)throw new Error('Missing reading region');
      const title=next.querySelector('.aqw__heading');if(title && root.getAttribute('aria-labelledby'))title.id=root.getAttribute('aria-labelledby');
      content.replaceChildren(...[...next.childNodes].map(n=>document.importNode(n,true)));
      Drupal.behaviors.extlink?.attach?.(content,window.drupalSettings||{});
    }else if(root.hasAttribute('data-aqw-map-readings')){
      if(root.querySelector('.property-map')?.getAttribute('aria-busy')==='true')return false;
      const readings=JSON.parse(incoming.getAttribute('data-aqw-station-readings')||'[]');
      if(!Array.isArray(readings))throw new Error('Missing station readings');
      for(const card of root.querySelectorAll('.property-map__card')){
        const row=readings.find(r=>r.id===card.dataset.location)||{description:Drupal.t('Reading unavailable in latest results.'),summary:Drupal.t('Reading unavailable in latest results.')};
        const description=card.querySelector('.property-map__description');if(description)description.textContent=String(row.description||'');
        card.dataset.summary=String(row.summary||'');
      }
      const meta=root.querySelector('[data-aqw-map-meta]'),next=incoming.querySelector('[data-aqw-map-meta]');
      if(!meta||!next)throw new Error('Missing retrieval metadata');
      meta.replaceChildren(...[...next.childNodes].map(n=>document.importNode(n,true)));
      root.setAttribute('data-aqw-station-readings',JSON.stringify(readings));
      root.querySelector('.property-map')?.dispatchEvent(new CustomEvent('property-map:readings-updated'));
    }
    return true;
  }
  function refresh(root){
    if(pending)return pending;
    const roots=all(), buttons=roots.map(r=>r.querySelector('[data-aqw-refresh]')).filter(Boolean);
    buttons.forEach(b=>b.setAttribute('aria-disabled','true'));status(root,'Loading readings…');
    const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),15000);
    pending=(async()=>{
      try{
        const url=new URL(window.location.href);url.hash='';
        const response=await window.fetch(url.href,{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{'X-Requested-With':'XMLHttpRequest'}});
        if(!response.ok || new URL(response.url||url.href).origin!==url.origin)throw new Error('Readings request failed');
        // Template content stays inert: do not fetch camera images/iframes or run scripts.
        const template=document.createElement('template');template.innerHTML=await response.text();const doc=template.content;
        const incoming=[...doc.querySelectorAll('[data-aqw-key]')];
        if(!incoming.length)throw new Error('Readings no longer accessible');
        let deferred=false,matched=0;
        for(const target of roots){
          if(!target.isConnected)continue;
          const next=incoming.find(n=>n.getAttribute('data-aqw-key')===target.getAttribute('data-aqw-key'));
          if(next){matched++;if(!apply(target,next))deferred=true;}
        }
        if(!matched)throw new Error('Readings no longer accessible');
        const disposition=root.querySelector('[data-aqw-timing]')?.getAttribute('data-disposition');
        status(root,deferred?'Some readings were not replaced while content is focused or a station search is in progress. Refresh again after it finishes.':disposition==='cache'?'Using cached results; no new source check. Displayed readings may be unchanged.':disposition==='backoff'?'Source retry is delayed by the five-minute backoff. See availability and retrieval times beside the readings.':disposition==='failed'?'Source request failed. See retrieval status beside the readings.':disposition==='busy'?'Another source check is in progress. Displayed readings may be unchanged.':'Source checked. Displayed readings may be unchanged.');
      }catch(_){status(root,'Readings could not all be refreshed. Check the displayed retrieval times and try again.');}
      finally{clearTimeout(timer);buttons.forEach(b=>b.removeAttribute('aria-disabled'));pending=null;}
    })();return pending;
  }
  Drupal.behaviors.aqReadings={attach(context){once('aq-readings','[data-aqw-key]',context).forEach(root=>{
    const button=root.querySelector('[data-aqw-refresh]');if(!button)return;button.hidden=false;
    button.addEventListener('click',()=>refresh(root));
  });}};
  Drupal.aqReadings={refresh};
})(Drupal,once);
