#!/usr/bin/env python3
"""Which Meck modules a MEO site gets, from scripts/meck-modules.yml.

  meck_modules.py HOSTNAME             modules for that site, space separated
  meck_modules.py HOSTNAME --explain   the same, by group, with what to do next
  meck_modules.py --check              check the list (every module exists)
  meck_modules.py --pick "KEYS"        read Stage domains (one per line) and
                                       print one domain per site whose key
                                       is in KEYS ("all", or keys separated by
                                       commas or spaces); the rest are listed
                                       as skipped on stderr

Used by the "Turn on modules" option of the Deploy to MEO Stage workflow,
which runs "drush en -y" with the list. It only ever adds modules.
"""

import os
import re
import sys

import yaml

HERE = os.path.dirname(os.path.abspath(__file__))
LIST = os.path.join(HERE, "meck-modules.yml")
MODULE_DIRS = [
    os.path.join(HERE, "..", "docroot", "core", "modules"),
    os.path.join(HERE, "..", "docroot", "modules", "custom"),
    os.path.join(HERE, "..", "docroot", "modules", "contrib"),
    os.path.join(HERE, "..", "docroot", "modules", "pid_ws"),
]
ENV_WORDS = r"(?:stage|staging|test|dev|qa|ode\d*)"
# Acquia's own addresses for a site: county-mecklenburgmeostage.prod.acquia-
# sites.com (MEO) or county.dev-mecklenburgacsf.acsitefactory.com (Site
# Factory). The site's name is the first label, before "-<group><env>".
ACQUIA_HOST = re.compile(r"\.(?:acquia-sites\.com|acsitefactory\.com)$")
# MEO sites keep their Site Factory names; these are the keys the D11 code
# uses for them (the same as meck_meo_site_key() in meo-splits.php).
MEO_NAMES = {"county": "www", "home": "www", "parks": "parkandrec", "hlc": "hl"}
NAME = re.compile(r"^[a-z][a-z0-9_]*$")


def site_key(hostname):
    """parkandrec.mecknc.gov, stage-parkandrec.x, parkandrec-stage.x and stage.parkandrec.x -> parkandrec.

    Acquia's own addresses use the site's MEO name, mapped by MEO_NAMES:
    parks-mecklenburgmeostage.prod.acquia-sites.com -> parkandrec,
    county-mecklenburgmeostage.prod.acquia-sites.com -> www.

    The same rule as meck_meo_site_key() in factory-hooks/post-settings-php/meo-splits.php.
    """
    host = hostname.strip().lower()
    host = re.sub(r"^[a-z]+://", "", host).split("/")[0].split(":")[0]
    labels = [part for part in host.split(".") if part]
    if len(labels) > 2 and re.fullmatch(ENV_WORDS, labels[0]):
        labels = labels[1:]
    first = labels[0] if labels else ""
    if ACQUIA_HOST.search(host) and "-" in first:
        first = first.rsplit("-", 1)[0]
    first = re.sub(r"^" + ENV_WORDS + r"[-_]", "", first)
    first = re.sub(r"[-_]" + ENV_WORDS + r"$", "", first)
    return MEO_NAMES.get(first, first)


def pick(domains, keys):
    """One domain per site whose key is in keys; returns (kept, skipped).

    keys is "all" or site keys separated by commas or spaces. Several domains
    of one site give that site once, preferring Acquia's own address (always
    on this environment), then the first in sorted order.
    """
    wanted = {k for k in re.split(r"[,\s]+", keys.strip().lower()) if k}
    kept, skipped, seen = [], [], set()
    domains = {d.strip() for d in domains if d.strip()}
    for domain in sorted(domains, key=lambda d: (not ACQUIA_HOST.search(d.lower()), d)):
        key = site_key(domain)
        if "all" not in wanted and key not in wanted:
            skipped.append(domain)
        elif key not in seen:
            seen.add(key)
            kept.append(domain)
    return kept, skipped


def load(path=LIST):
    with open(path, encoding="utf-8") as handle:
        data = yaml.safe_load(handle) or {}
    groups = data.get("groups")
    if not isinstance(groups, list) or not groups:
        raise ValueError("meck-modules.yml has no groups")
    for i, group in enumerate(groups, 1):
        where = "group %d (%s)" % (i, group.get("label", "no label"))
        sites = group.get("sites")
        if sites != "all" and not (isinstance(sites, list) and sites):
            raise ValueError(where + ": sites must be 'all' or a list of site keys")
        if sites != "all" and group.get("except"):
            raise ValueError(where + ": 'except' only goes with sites: all")
        modules = group.get("modules")
        if not isinstance(modules, list) or not modules:
            raise ValueError(where + ": no modules")
        for name in modules:
            if not isinstance(name, str) or not NAME.match(name):
                raise ValueError(where + ": bad module name %r" % (name,))
    return groups


def groups_for(hostname, groups):
    key = site_key(hostname)
    picked = []
    for group in groups:
        sites = group["sites"]
        if sites == "all":
            if key in (group.get("except") or []):
                continue
        elif key not in sites:
            continue
        picked.append(group)
    return picked


def modules_for(hostname, groups):
    seen = []
    for group in groups_for(hostname, groups):
        for name in group["modules"]:
            if name not in seen:
                seen.append(name)
    return seen


def module_exists(name):
    for base in MODULE_DIRS:
        for root, dirs, files in os.walk(base):
            if name + ".info.yml" in files:
                return True
            # Do not walk into a module's own tests and vendor folders.
            dirs[:] = [d for d in dirs if d not in ("tests", "vendor", "node_modules")]
    return False


def main(argv):
    groups = load()
    if argv[1:] == ["--check"]:
        missing = sorted({n for g in groups for n in g["modules"] if not module_exists(n)})
        if missing:
            print("Not in the codebase: " + ", ".join(missing))
            return 1
        print("ok: %d groups" % len(groups))
        return 0
    if len(argv) == 3 and argv[1] == "--pick":
        kept, skipped = pick(sys.stdin.read().split(), argv[2])
        for domain in skipped:
            print("skipped (not a D11 site yet): " + domain, file=sys.stderr)
        print("\n".join(kept))
        return 0
    if len(argv) < 2 or argv[1].startswith("-"):
        print(__doc__.strip())
        return 2
    host = argv[1]
    if "--explain" in argv[2:]:
        print("Site key: " + site_key(host))
        for group in groups_for(host, groups):
            print("- %s: %s" % (group.get("label", ""), " ".join(group["modules"])))
            if group.get("then"):
                print("  Then: " + " ".join(group["then"].split()))
        return 0
    print(" ".join(modules_for(host, groups)))
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
