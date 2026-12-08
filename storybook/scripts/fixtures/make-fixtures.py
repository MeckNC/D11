#!/usr/bin/env python3
"""Storybook fixtures, step 3: turns /shared/logs/sb (copied here) into
fixtures/*.json and static/meck/*.css.

Usage: python3 scripts/fixtures/make-fixtures.py <folder with the sb json files>
"""
import collections
import glob
import json
import os
import re
import sys

SRC = sys.argv[1] if len(sys.argv) > 1 else 'sb'
ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')
DST = os.path.join(ROOT, 'fixtures')
STATIC = os.path.join(ROOT, 'static', 'meck')
COUNTY = 'county-mecklenburgmeostage.prod.acquia-sites.com'
CODE = re.compile(r'^/(themes|modules|core|libraries|profiles)/')
PREFER = ['county', 'parks', 'hlc', 'health', 'aq']


def absolutize(html, host):
    """Content (files, links) points at the site it came from; code stays on this host."""
    base = 'https://' + host
    html = re.sub(r'(?<=[\s,"\'(])(/sites/)', base + r'\1', html)
    return re.sub(
        r'(?P<a>\b(?:href|src|action|poster|data-src)=")(?P<u>/(?!/)[^"]*)"',
        lambda m: m.group('a') + (m.group('u') if CODE.match(m.group('u')) else base + m.group('u')) + '"',
        html,
    )


county = json.load(open(os.path.join(SRC, '_county.json')))
for key, css in county['cssfile'].items():
    open(os.path.join(STATIC, f'meck-{key}.css'), 'w').write(css or '')
json.dump({k: county[k] for k in ('palette', 'gradients', 'type', 'fonts', 'fonts_url', 'elements', 'groups', 'tones')},
          open(os.path.join(DST, 'foundations.json'), 'w'), indent=1)

blocks = collections.defaultdict(list)
for path in sorted(glob.glob(os.path.join(SRC, '*--*.json'))):
    item = json.load(open(path))
    blocks[item['plugin']].append(item)
out = {}
for pid, items in blocks.items():
    items.sort(key=lambda d: (PREFER.index(d['site']) if d['site'] in PREFER else 99, -len(d['html'])))
    chosen = []
    for d in items:
        if any(c['site'] == d['site'] for c in chosen):
            continue
        chosen.append({'site': d['site'], 'host': d['host'], 'page': d['title'], 'nid': d['nid'],
                       'html': absolutize(d['html'], d['host']), 'css': d['css'], 'js': d['js'], 'settings': d['settings']})
        if len(chosen) == 3:
            break
    out[pid] = {'label': items[0]['label'], 'provider': items[0]['provider'], 'samples': chosen}
json.dump(out, open(os.path.join(DST, 'blocks.json'), 'w'))

templates = {}
for cid, item in county['sdc'].items():
    if 'error' in item or cid.startswith('navigation:') or not item.get('has_examples'):
        continue
    if len(re.sub(r'<[^>]+>|\s', '', item['html'])) < 3 and '<img' not in item['html'] and '<svg' not in item['html']:
        continue
    templates[cid] = {k: item[k] for k in ('name', 'description', 'group', 'provider', 'props', 'css', 'js', 'settings')}
    templates[cid]['html'] = absolutize(item['html'], COUNTY)
json.dump(templates, open(os.path.join(DST, 'templates.json'), 'w'))
print(f'{len(out)} components, {len(templates)} building blocks')
