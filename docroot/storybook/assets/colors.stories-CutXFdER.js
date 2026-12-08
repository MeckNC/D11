import{f as s}from"./foundations-ny6ajT9_.js";import{e as a}from"./render-CPph5_C3.js";const w={title:"Foundations/Colors",parameters:{docs:{description:{component:"The Meck palette (Meck Colors) as set on County. Components store a palette ref (for example county_2027/navy) and render it as its CSS variable, never a raw hex."}}}},x=e=>{var c,l,p;return`
  <li class="sb-swatch">
    <div class="sb-swatch__chip" style="background:${a(e.hex)};color:${a(((c=e.aa)==null?void 0:c.text)||"#000")}">Aa · ${a(((l=e.aa)==null?void 0:l.level)||"")}</div>
    <div class="sb-swatch__body">
      <strong>${a(e.label)}</strong>
      <code>${a(e.hex)}</code><br>
      <code>${a(e.ref)}</code><br>
      <code>${a(e.var)}</code><br>
      ${a(((p=e.aa)==null?void 0:p.label)||"")}
    </div>
  </li>`},d=e=>`<h2>${a(e.label)}</h2><ul class="sb-grid">${e.colors.map(x).join("")}</ul>`,t={name:"All palettes",render:()=>`<div class="sb-page"><h1>Colors</h1><p>Each swatch shows its name, hex value, palette ref and CSS variable, and the text color that passes WCAG contrast on it.</p>${s.palette.map(d).join("")}</div>`},r={name:"County 2027",render:()=>`<div class="sb-page">${d(s.palette.find(e=>e.id==="county_2027")||s.palette[0])}</div>`},o={name:"Park and Rec",render:()=>`<div class="sb-page">${d(s.palette.find(e=>e.id==="park_and_rec")||s.palette[1])}</div>`},n={name:"County 2020",render:()=>`<div class="sb-page">${d(s.palette.find(e=>e.id==="county_2020")||s.palette[2])}</div>`};var i,m,u;t.parameters={...t.parameters,docs:{...(i=t.parameters)==null?void 0:i.docs,source:{originalSource:`{
  name: 'All palettes',
  render: () => \`<div class="sb-page"><h1>Colors</h1><p>Each swatch shows its name, hex value, palette ref and CSS variable, and the text color that passes WCAG contrast on it.</p>\${f.palette.map(group).join('')}</div>\`
}`,...(u=(m=t.parameters)==null?void 0:m.docs)==null?void 0:u.source}}};var v,h,g;r.parameters={...r.parameters,docs:{...(v=r.parameters)==null?void 0:v.docs,source:{originalSource:`{
  name: 'County 2027',
  render: () => \`<div class="sb-page">\${group(f.palette.find(g => g.id === 'county_2027') || f.palette[0])}</div>\`
}`,...(g=(h=r.parameters)==null?void 0:h.docs)==null?void 0:g.source}}};var b,f,C;o.parameters={...o.parameters,docs:{...(b=o.parameters)==null?void 0:b.docs,source:{originalSource:`{
  name: 'Park and Rec',
  render: () => \`<div class="sb-page">\${group(f.palette.find(g => g.id === 'park_and_rec') || f.palette[1])}</div>\`
}`,...(C=(f=o.parameters)==null?void 0:f.docs)==null?void 0:C.source}}};var $,y,_;n.parameters={...n.parameters,docs:{...($=n.parameters)==null?void 0:$.docs,source:{originalSource:`{
  name: 'County 2020',
  render: () => \`<div class="sb-page">\${group(f.palette.find(g => g.id === 'county_2020') || f.palette[2])}</div>\`
}`,...(_=(y=n.parameters)==null?void 0:y.docs)==null?void 0:_.source}}};const A=["AllColors","County2027","ParkAndRec","County2020"];export{t as AllColors,n as County2020,r as County2027,o as ParkAndRec,A as __namedExportsOrder,w as default};
