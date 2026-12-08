import{f as k}from"./foundations-ny6ajT9_.js";import{e as p}from"./render-CPph5_C3.js";const f={title:"Foundations/Buttons",parameters:{docs:{description:{component:"Meck Buttons: <code>meck-button meck-button--solid meck-button--{tone}</code> or <code>meck-button meck-button--white meck-button--{tone}</code>. Links that act as buttons use the same classes; never underlined links."}}}},m={blue:"Blue",green:"Green",teal:"Teal",purple:"Purple",orange:"Orange",gold:"Gold",red:"Red",navy:"Navy",grey:"Grey"},h=Object.keys(k.tones||m),v=t=>`
  <span class="sb-buttons__tone">${p(m[t]||t)}</span>
  <a class="meck-button meck-button--solid meck-button--${t}" href="#buttons">Apply now</a>
  <a class="meck-button meck-button--white meck-button--${t}" href="#buttons">Learn more</a>
  <button type="button" class="meck-button meck-button--solid meck-button--${t}" disabled>Unavailable</button>`,e={name:"All tones",render:()=>`<div class="sb-page"><h1>Buttons</h1><p>Every Meck tone in its two styles, Solid and White, and disabled. Each pair meets WCAG contrast for its label and outline.</p>
    <div class="sb-buttons"><span></span><strong>Solid</strong><strong>White</strong><strong>Disabled</strong>${h.map(v).join("")}</div></div>`},s={render:()=>`<div class="sb-page"><h2>Sizes</h2><p>
    <a class="meck-button meck-button--solid meck-button--blue" href="#buttons">Default</a>
    <a class="meck-button meck-button--solid meck-button--blue meck-button--small" href="#buttons">Small</a></p>
    <h2>Full width on phones</h2><p><a class="meck-button meck-button--solid meck-button--blue meck-button--phone-full" href="#buttons">Search all County sites</a></p></div>`},n={name:"On dark bands",render:()=>`<div class="sb-page"><div class="sb-band" style="background:var(--meck-county-2027-navy,#001E62)">
    <a class="meck-button meck-button--white meck-button--navy" href="#buttons">White on Navy</a>
    <a class="meck-button meck-button--white meck-button--blue" href="#buttons">White on Blue</a></div></div>`};var o,a,c;e.parameters={...e.parameters,docs:{...(o=e.parameters)==null?void 0:o.docs,source:{originalSource:`{
  name: 'All tones',
  render: () => \`<div class="sb-page"><h1>Buttons</h1><p>Every Meck tone in its two styles, Solid and White, and disabled. Each pair meets WCAG contrast for its label and outline.</p>
    <div class="sb-buttons"><span></span><strong>Solid</strong><strong>White</strong><strong>Disabled</strong>\${tones.map(row).join('')}</div></div>\`
}`,...(c=(a=e.parameters)==null?void 0:a.docs)==null?void 0:c.source}}};var r,u,l;s.parameters={...s.parameters,docs:{...(r=s.parameters)==null?void 0:r.docs,source:{originalSource:`{
  render: () => \`<div class="sb-page"><h2>Sizes</h2><p>
    <a class="meck-button meck-button--solid meck-button--blue" href="#buttons">Default</a>
    <a class="meck-button meck-button--solid meck-button--blue meck-button--small" href="#buttons">Small</a></p>
    <h2>Full width on phones</h2><p><a class="meck-button meck-button--solid meck-button--blue meck-button--phone-full" href="#buttons">Search all County sites</a></p></div>\`
}`,...(l=(u=s.parameters)==null?void 0:u.docs)==null?void 0:l.source}}};var b,d,i;n.parameters={...n.parameters,docs:{...(b=n.parameters)==null?void 0:b.docs,source:{originalSource:`{
  name: 'On dark bands',
  render: () => \`<div class="sb-page"><div class="sb-band" style="background:var(--meck-county-2027-navy,#001E62)">
    <a class="meck-button meck-button--white meck-button--navy" href="#buttons">White on Navy</a>
    <a class="meck-button meck-button--white meck-button--blue" href="#buttons">White on Blue</a></div></div>\`
}`,...(i=(d=n.parameters)==null?void 0:d.docs)==null?void 0:i.source}}};const S=["AllTones","Sizes","OnDarkBands"];export{e as AllTones,n as OnDarkBands,s as Sizes,S as __namedExportsOrder,f as default};
