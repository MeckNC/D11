import f from '../../fixtures/foundations.json';
import { esc } from '../render.js';

export default {
  title: 'Foundations/Buttons',
  parameters: { docs: { description: { component: 'Meck Buttons: <code>meck-button meck-button--solid meck-button--{tone}</code> or <code>meck-button meck-button--white meck-button--{tone}</code>. Links that act as buttons use the same classes; never underlined links.' } } },
};

const NAMES = { blue: 'Blue', green: 'Green', teal: 'Teal', purple: 'Purple', orange: 'Orange', gold: 'Gold', red: 'Red', navy: 'Navy', grey: 'Grey' };
const tones = Object.keys(f.tones || NAMES);

const row = (tone) => `
  <span class="sb-buttons__tone">${esc(NAMES[tone] || tone)}</span>
  <a class="meck-button meck-button--solid meck-button--${tone}" href="#buttons">Apply now</a>
  <a class="meck-button meck-button--white meck-button--${tone}" href="#buttons">Learn more</a>
  <button type="button" class="meck-button meck-button--solid meck-button--${tone}" disabled>Unavailable</button>`;

export const AllTones = {
  name: 'All tones',
  render: () => `<div class="sb-page"><h1>Buttons</h1><p>Every Meck tone in its two styles, Solid and White, and disabled. Each pair meets WCAG contrast for its label and outline.</p>
    <div class="sb-buttons"><span></span><strong>Solid</strong><strong>White</strong><strong>Disabled</strong>${tones.map(row).join('')}</div></div>`,
};

export const Sizes = {
  render: () => `<div class="sb-page"><h2>Sizes</h2><p>
    <a class="meck-button meck-button--solid meck-button--blue" href="#buttons">Default</a>
    <a class="meck-button meck-button--solid meck-button--blue meck-button--small" href="#buttons">Small</a></p>
    <h2>Full width on phones</h2><p><a class="meck-button meck-button--solid meck-button--blue meck-button--phone-full" href="#buttons">Search all County sites</a></p></div>`,
};

export const OnDarkBands = {
  name: 'On dark bands',
  render: () => `<div class="sb-page"><div class="sb-band" style="background:var(--meck-county-2027-navy,#001E62)">
    <a class="meck-button meck-button--white meck-button--navy" href="#buttons">White on Navy</a>
    <a class="meck-button meck-button--white meck-button--blue" href="#buttons">White on Blue</a></div></div>`,
};
