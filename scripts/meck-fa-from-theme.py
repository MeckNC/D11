#!/usr/bin/env python3
"""Fills Meck Font Awesome's drop-in folder from the meck theme's Pro build.

  python3 scripts/meck-fa-from-theme.py

The meck theme already ships the county's licensed Font Awesome Pro (its
build copies it from the @fortawesome/fontawesome-pro package into
docroot/themes/custom/meck/dist/fontawesome). This copies its Solid, Regular,
Light, Thin and Brands fonts into docroot/modules/custom/pid_ws/
meck_fontawesome/fontawesome/webfonts and writes index.json, catalog.json and
css/meck-fa-fonts.css, as the module's own build step (fa-build.php) does
from a Pro "for the web" zip. Nothing is downloaded.

Icon names and code points come from the theme's fontawesome.min.css and
brands.min.css. Labels and search words are kept from the existing catalog
where an icon was already there; new icons get a label from their name.
Duotone is left out: Font Awesome 7 draws it differently from 6, which the
module's duotone drawing expects.
"""

import json
import os
import re
import shutil
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
THEME = os.path.join(ROOT, "docroot/themes/custom/meck/dist/fontawesome")
MODULE = os.path.join(ROOT, "docroot/modules/custom/pid_ws/meck_fontawesome")
DROP = os.path.join(MODULE, "fontawesome")

# Style => (label, font file, weight). Classic styles hold every classic icon.
STYLES = {
    "solid": ("Solid", "fa-solid-900.woff2", 900),
    "regular": ("Regular", "fa-regular-400.woff2", 400),
    "light": ("Light", "fa-light-300.woff2", 300),
    "thin": ("Thin", "fa-thin-100.woff2", 100),
    "brands": ("Brands", "fa-brands-400.woff2", 400),
}
CLASSIC = ["solid", "regular", "light", "thin"]


def parse(path):
    """Icon name => code point (hex) from a Font Awesome 7 stylesheet."""
    out = {}
    text = open(path, encoding="utf-8").read()
    for selectors, value in re.findall(r'([^{}]+)\{--fa:"([^"]*)"', text):
        if value.startswith("\\"):
            code = value[1:].lower()
        elif len(value) == 1:
            code = "%x" % ord(value)
        else:
            continue
        for selector in selectors.split(","):
            match = re.fullmatch(r"\s*\.fa-([a-z0-9-]+)\s*", selector)
            if match:
                out[match.group(1)] = code
    return out


def version(path):
    match = re.search(r"Font Awesome Pro ([0-9.]+)", open(path, encoding="utf-8").read(2000))
    return match.group(1) if match else ""


def label(name):
    return " ".join(part.capitalize() for part in name.split("-"))


def main():
    core_css = os.path.join(THEME, "css/fontawesome.min.css")
    brands_css = os.path.join(THEME, "css/brands.min.css")
    for needed in [core_css, brands_css] + [os.path.join(THEME, "webfonts", s[1]) for s in STYLES.values()]:
        if not os.path.isfile(needed):
            print("Missing from the theme build: " + needed)
            return 1
    ver = version(core_css)
    if not ver:
        print("The theme's Font Awesome is not Pro; nothing changed.")
        return 1
    brands = parse(brands_css)
    classic = {n: c for n, c in parse(core_css).items() if n not in brands}

    old = {}
    old_file = os.path.join(DROP, "catalog.json")
    if os.path.isfile(old_file):
        old = json.load(open(old_file, encoding="utf-8")).get("icons", {})

    icons = {}
    for name, code in sorted(classic.items()):
        icons[name] = (code, CLASSIC)
    for name, code in sorted(brands.items()):
        icons[name] = (code, ["brands"])

    catalog_icons = {}
    index_icons = {}
    for name in sorted(icons):
        code, styles = icons[name]
        previous = old.get(name)
        text = previous[0] if previous else label(name)
        words = previous[3] if previous and len(previous) > 3 else text.lower()
        catalog_icons[name] = [text, code, styles, words]
        index_icons[name] = [text, code, styles]

    counts = {key: sum(1 for c, s in icons.values() if key in s) for key in STYLES}
    styles = {
        key: {"label": lab, "file": file, "weight": weight, "duotone": False, "count": counts[key]}
        for key, (lab, file, weight) in STYLES.items()
    }
    head = {"edition": "pro", "version": ver, "source": "meck theme dist/fontawesome (Font Awesome Pro, county license)"}

    os.makedirs(os.path.join(DROP, "webfonts"), exist_ok=True)
    for name in os.listdir(os.path.join(DROP, "webfonts")):
        os.remove(os.path.join(DROP, "webfonts", name))
    for _, file, _ in STYLES.values():
        shutil.copyfile(os.path.join(THEME, "webfonts", file), os.path.join(DROP, "webfonts", file))
    with open(os.path.join(DROP, "index.json"), "w", encoding="utf-8") as handle:
        json.dump(dict(head, styles=styles, icons=index_icons), handle, separators=(",", ":"))
    with open(os.path.join(DROP, "catalog.json"), "w", encoding="utf-8") as handle:
        json.dump(dict(head, styles=styles, icons=catalog_icons), handle, separators=(",", ":"))
    with open(os.path.join(DROP, "LICENSE.txt"), "w", encoding="utf-8") as handle:
        handle.write(
            "Font Awesome Pro " + ver + " by Fonticons, Inc. (https://fontawesome.com)\n\n"
            "Commercial License (https://fontawesome.com/license), held by Mecklenburg County.\n"
            "These files are copied from the meck theme's build of the licensed\n"
            "@fortawesome/fontawesome-pro package (scripts/meck-fa-from-theme.py).\n"
            "Do not redistribute outside the county's sites.\n"
        )

    css = ["/* Generated by scripts/meck-fa-from-theme.py from Font Awesome Pro " + ver + " (meck theme build). Do not edit. */"]
    for key, (_, file, weight) in STYLES.items():
        css += [
            "@font-face {",
            '  font-family: "Meck FA ' + key + '";',
            "  font-style: normal;",
            "  font-weight: " + str(weight) + ";",
            "  font-display: swap;",
            '  src: url("../fontawesome/webfonts/' + file + '") format("woff2");',
            "}",
            ".meck-fa--" + key + ",",
            "#drupal-off-canvas-wrapper .meck-fa--" + key + " {",
            '  font-family: "Meck FA ' + key + '";',
            "  font-weight: " + str(weight) + ";",
            "}",
        ]
    with open(os.path.join(MODULE, "css/meck-fa-fonts.css"), "w", encoding="utf-8") as handle:
        handle.write("\n".join(css) + "\n")

    print("Font Awesome Pro %s: %d icons (%s)." % (ver, len(icons), ", ".join("%s %d" % (k, counts[k]) for k in STYLES)))
    return 0


if __name__ == "__main__":
    sys.exit(main())
