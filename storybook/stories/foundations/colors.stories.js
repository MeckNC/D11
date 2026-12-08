import f from '../../fixtures/foundations.json';
import { esc } from '../render.js';

export default {
  title: 'Foundations/Colors',
  parameters: { docs: { description: { component: 'The Meck palette (Meck Colors) as set on County. Components store a palette ref (for example county_2027/navy) and render it as its CSS variable, never a raw hex.' } } },
};

const swatch = (c) => `
  <li class="sb-swatch">
    <div class="sb-swatch__chip" style="background:${esc(c.hex)};color:${esc(c.aa?.text || '#000')}">Aa · ${esc(c.aa?.level || '')}</div>
    <div class="sb-swatch__body">
      <strong>${esc(c.label)}</strong>
      <code>${esc(c.hex)}</code><br>
      <code>${esc(c.ref)}</code><br>
      <code>${esc(c.var)}</code><br>
      ${esc(c.aa?.label || '')}
    </div>
  </li>`;

const group = (g) => `<h2>${esc(g.label)}</h2><ul class="sb-grid">${g.colors.map(swatch).join('')}</ul>`;

export const AllColors = {
  name: 'All palettes',
  render: () => `<div class="sb-page"><h1>Colors</h1><p>Each swatch shows its name, hex value, palette ref and CSS variable, and the text color that passes WCAG contrast on it.</p>${f.palette.map(group).join('')}</div>`,
};

export const County2027 = {
  name: 'County 2027',
  render: () => `<div class="sb-page">${group(f.palette.find((g) => g.id === 'county_2027') || f.palette[0])}</div>`,
};

export const ParkAndRec = {
  name: 'Park and Rec',
  render: () => `<div class="sb-page">${group(f.palette.find((g) => g.id === 'park_and_rec') || f.palette[1])}</div>`,
};

export const County2020 = {
  name: 'County 2020',
  render: () => `<div class="sb-page">${group(f.palette.find((g) => g.id === 'county_2020') || f.palette[2])}</div>`,
};
