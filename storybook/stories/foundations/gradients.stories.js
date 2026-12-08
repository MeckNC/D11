import f from '../../fixtures/foundations.json';
import { esc } from '../render.js';

export default {
  title: 'Foundations/Gradients',
  parameters: { docs: { description: { component: 'Meck gradients (Meck Colors), used by the hero and title bands.' } } },
};

export const AllGradients = {
  name: 'All gradients',
  render: () => `<div class="sb-page"><h1>Gradients</h1><ul class="sb-grid">${f.gradients.map((g) => `
    <li class="sb-swatch"><div class="sb-gradient" style="background:${esc(g.css)}, #fff"></div>
    <div class="sb-swatch__body"><strong>${esc(g.label)}</strong><code>${esc(g.id)}</code></div></li>`).join('')}</ul></div>`,
};
