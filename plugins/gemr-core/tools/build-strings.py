#!/usr/bin/env python3
"""
Builds data/ui-strings.json: the catalogue of interface phrases that can be reworded in the dashboard
(Settings > Interface phrases).

  python3 build-strings.py <plugin folder> <theme folder>

It collects the texts passed to the translation functions in the files that draw the public site,
plus the phrases listed in the English translation files. Run it again after adding phrases to the code.
"""
import glob
import json
import os
import re
import sys

CALL = re.compile(r"\b(?:__|_e|_x|_ex|_n|esc_html__|esc_html_e|esc_attr__|esc_attr_e|esc_html_x|esc_attr_x)\(\s*'((?:[^'\\]|\\.)*)'")
ARABIC = re.compile(r'[ء-ي]')
# Plugin files that draw the public site (the rest is dashboard screens).
PLUGIN_PUBLIC = ['templates/**/*.php', 'inc/geomap.php', 'inc/queries.php', 'inc/helpers.php', 'inc/seo.php',
                 'inc/content.php', 'inc/search.php', 'inc/complaints.php']


def texts(path):
    src = open(path, encoding='utf-8').read()
    return [m.group(1).replace("\\'", "'").replace('\\\\', '\\') for m in CALL.finditer(src)]


def l10n_keys(path):
    if not os.path.exists(path):
        return []
    src = open(path, encoding='utf-8').read()
    return [m.group(1).replace("\\'", "'") for m in re.finditer(r"^\t\t'((?:[^'\\]|\\.)*)'\s*=>", src, re.M)]


def main(plugin, theme):
    out = {'gemr-strata': [], 'gemr-core': []}
    for f in sorted(glob.glob(os.path.join(theme, '**/*.php'), recursive=True)):
        if '/languages/' not in f:
            out['gemr-strata'] += texts(f)
    out['gemr-strata'] += l10n_keys(os.path.join(theme, 'languages/en_US.l10n.php'))
    for pattern in PLUGIN_PUBLIC:
        for f in sorted(glob.glob(os.path.join(plugin, pattern), recursive=True)):
            out['gemr-core'] += texts(f)
    out['gemr-core'] += l10n_keys(os.path.join(plugin, 'languages/gemr-core-en_US.l10n.php'))
    for domain in out:
        seen, keep = set(), []
        for t in out[domain]:
            if t and t not in seen and ARABIC.search(t):
                seen.add(t)
                keep.append(t)
        out[domain] = sorted(keep)
        print(domain, len(keep))
    json.dump(out, open(os.path.join(plugin, 'data/ui-strings.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=0)


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
