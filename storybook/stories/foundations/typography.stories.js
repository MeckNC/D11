import f from '../../fixtures/foundations.json';
import { esc } from '../render.js';

export default {
  title: 'Foundations/Typography',
  parameters: { docs: { description: { component: 'Meck Typography styles as set on County: font, weight, size on desktop and phones, line height and color.' } } },
};

const FOX = 'The quick brown fox jumps over the lazy dog';
const specimen = (el, tag) => {
  switch (el.specimen) {
    case 'links': return `<p><a href="#typography">${FOX}</a></p>`;
    case 'blockquote': return `<blockquote><p>${FOX}.</p><cite>Mecklenburg County</cite></blockquote>`;
    case 'list-ul': return '<ul><li>Pay property taxes</li><li>Find a park</li><li>Apply for a job</li></ul>';
    case 'list-ol': return '<ol><li>Find your bill</li><li>Choose how to pay</li><li>Keep your receipt</li></ol>';
    case 'list-dl': return '<dl><dt>Hours</dt><dd>Monday to Friday, 8 a.m. to 5 p.m.</dd></dl>';
    case 'code': return tag === 'pre' ? `<pre>${FOX}</pre>` : `<p>Run <code>drush cr</code> after a change.</p>`;
    case 'mark': return `<p>${FOX.replace('brown fox', '<mark>brown fox</mark>')}</p>`;
    case 'table': return '<table class="usa-table"><caption>Office hours</caption><thead><tr><th scope="col">Day</th><th scope="col">Hours</th></tr></thead><tbody><tr><td>Monday</td><td>8 a.m. to 5 p.m.</td></tr></tbody></table>';
    case 'button': return '<p><button type="button" class="meck-button meck-button--solid meck-button--blue">Apply now</button></p>';
    case 'form': return '<div class="usa-form-group"><label class="usa-label" for="sb-name">Your name</label><div class="usa-hint">As on your ID.</div><input class="usa-input" id="sb-name" type="text" value="Jane Doe"></div>';
    case 'component-heading': return `<h2>${FOX}</h2>`;
    default: return tag === 'small' || tag === 'strong' || tag === 'em' || tag === 'u' ? `<p><${tag}>${FOX}</${tag}></p>` : `<${tag}>${FOX}</${tag}>`;
  }
};

const spec = (s) => {
  const font = f.fonts[s.font]?.label || s.font;
  const rows = [
    ['Font', `${font} ${s.font_weight}${s.font_style === 'italic' ? ' italic' : ''}`],
    ['Desktop', `${s.size_desktop} / ${s.line_height_desktop}`],
    ['Phone', `${s.size_mobile} / ${s.line_height_mobile}`],
    ['Color', s.color ? `<code>${esc(s.color)}</code>${s.color_token ? ` <code>${esc(s.color_token)}</code>` : ''}` : 'Inherited'],
  ];
  if (s.text_transform && s.text_transform !== 'none') rows.push(['Transform', esc(s.text_transform)]);
  if (s.letter_spacing && s.letter_spacing !== '0') rows.push(['Tracking', esc(s.letter_spacing)]);
  return `<dl class="sb-spec">${rows.map(([k, v]) => `<dt>${k}</dt><dd>${k === 'Color' ? v : esc(v)}</dd>`).join('')}</dl>`;
};

const section = (groupId) => Object.entries(f.elements)
  .filter(([, el]) => el.group === groupId)
  .map(([id, el]) => {
    const s = f.type[id];
    if (!s || s.hidden) return '';
    return `<div class="sb-type-row" id="type-${id}"><div><p class="sb-spec"><strong>${esc(el.label)}</strong> · &lt;${esc(el.tag)}&gt;</p>${specimen(el, el.tag)}</div>${spec(s)}</div>`;
  }).join('');

export const AllStyles = {
  name: 'All styles',
  render: () => `<div class="sb-page"><h1>Typography</h1><p>Roboto for text and headings, Roboto Mono for code. Body text is at least 16px with a line height of at least 1.5; headings step down from H1 to H6.</p>${Object.entries(f.groups).map(([id, label]) => {
    const rows = section(id);
    return rows ? `<h2>${esc(label)}</h2>${rows}` : '';
  }).join('')}</div>`,
};

export const Headings = {
  render: () => `<div class="sb-page">${section('headings')}</div>`,
};

export const BodyText = {
  name: 'Body text',
  render: () => `<div class="sb-page">${section('body')}${section('inline')}${section('links')}</div>`,
};
