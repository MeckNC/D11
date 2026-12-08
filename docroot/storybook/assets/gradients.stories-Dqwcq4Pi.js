import{f as t}from"./foundations-ny6ajT9_.js";import{e as a}from"./render-CPph5_C3.js";const o={title:"Foundations/Gradients",parameters:{docs:{description:{component:"Meck gradients (Meck Colors), used by the hero and title bands."}}}},s={name:"All gradients",render:()=>`<div class="sb-page"><h1>Gradients</h1><ul class="sb-grid">${t.gradients.map(e=>`
    <li class="sb-swatch"><div class="sb-gradient" style="background:${a(e.css)}, #fff"></div>
    <div class="sb-swatch__body"><strong>${a(e.label)}</strong><code>${a(e.id)}</code></div></li>`).join("")}</ul></div>`};var d,r,i;s.parameters={...s.parameters,docs:{...(d=s.parameters)==null?void 0:d.docs,source:{originalSource:`{
  name: 'All gradients',
  render: () => \`<div class="sb-page"><h1>Gradients</h1><ul class="sb-grid">\${f.gradients.map(g => \`
    <li class="sb-swatch"><div class="sb-gradient" style="background:\${esc(g.css)}, #fff"></div>
    <div class="sb-swatch__body"><strong>\${esc(g.label)}</strong><code>\${esc(g.id)}</code></div></li>\`).join('')}</ul></div>\`
}`,...(i=(r=s.parameters)==null?void 0:r.docs)==null?void 0:i.source}}};const l=["AllGradients"];export{s as AllGradients,l as __namedExportsOrder,o as default};
