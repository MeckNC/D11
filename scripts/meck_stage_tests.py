#!/usr/bin/env python3
"""Which test plan sections and Stage sites cover a pull request's changes.

Used by .github/workflows/stage-pr-test.yml. Reads the changed files (one
path per line) and scripts/data/stage-test-map.yml.

  python3 scripts/meck_stage_tests.py --files changed.txt --docs-only
      prints "true" if every file is documentation (nothing to deploy).
  python3 scripts/meck_stage_tests.py --files changed.txt --sha SHA \
      --domains "www.stage.example,parkandrec.stage.example" [--run URL]
      prints the comment the workflow posts for the test bot.
  python3 scripts/meck_stage_tests.py --files changed.txt --explain
      prints which rule each file matched.
"""

import argparse
import os
import re
import sys

import yaml

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
from meck_modules import site_key  # noqa: E402

MAP = os.path.join(HERE, "data", "stage-test-map.yml")
TESTERS = [
    ("admin", "Admin Tester"),
    ("visitor", "Anonymous Visitor Tester"),
    ("accessibility", "Accessibility Tester"),
]
ALL = {
    "admin": list("ABCDEFGHIJKLMNO"),
    "visitor": list("ABCDEFGHI"),
    "accessibility": list("ABCDEFG"),
}
MARKER = "meck-stage-test"


def pattern(glob):
    """Shell-style pattern to a regex: ** any folders, * within one folder."""
    out, i = "", 0
    while i < len(glob):
        if glob.startswith("**/", i):
            out += "(?:.*/)?"
            i += 3
        elif glob.startswith("**", i):
            out += ".*"
            i += 2
        elif glob[i] == "*":
            out += "[^/]*"
            i += 1
        elif glob[i] == "?":
            out += "[^/]"
            i += 1
        else:
            out += re.escape(glob[i])
            i += 1
    return re.compile(out + r"\Z")


def load(path=MAP):
    with open(path) as fh:
        data = yaml.safe_load(fh)
    for rule in data["rules"]:
        rule["_re"] = [pattern(p) for p in rule["paths"]]
    data["_docs"] = [pattern(p) for p in data.get("docs_only", [])]
    return data


def matches(regexes, path):
    return any(r.match(path) for r in regexes)


def docs_only(data, files):
    return bool(files) and all(matches(data["_docs"], f) for f in files)


def plan(data, files):
    """Returns (sections by tester, site keys or None for every site, labels, per-file)."""
    sections = {k: set() for k, _ in TESTERS}
    sites, every_site = set(), False
    labels, per_file = {}, {}
    for f in files:
        if matches(data["_docs"], f):
            per_file[f] = ["documentation"]
            continue
        hit = []
        for rule in data["rules"]:
            if rule.get("fallback") and hit:
                continue
            if matches(rule["_re"], f):
                hit.append(rule)
        if not hit:
            hit = [dict(data["other"], label="Other files")]
        per_file[f] = [r["label"] for r in hit]
        for rule in hit:
            labels[rule["label"]] = labels.get(rule["label"], 0) + 1
            if rule.get("full"):
                for k in sections:
                    sections[k].update(ALL[k])
                every_site = True
            for k in sections:
                sections[k].update(rule.get(k, []))
            if rule.get("sites"):
                sites.update(rule["sites"])
            else:
                every_site = True
    return sections, (None if every_site else sites), labels, per_file


def comment(data, files, sha, domains, run_url=""):
    sections, sites, labels, _ = plan(data, files)
    domains = [d.strip() for d in domains if d.strip()]
    lines = [
        f"<!-- {MARKER} sha={sha} -->",
        "**Ready to test on Stage**",
        "",
        f"- Commit on Stage: `{sha}`",
    ]
    if run_url:
        lines.append(f"- Deploy run: {run_url}")
    if sites is None:
        lines.append("- Sites: every Stage site (www and the sites each section names)")
    else:
        found = [d for d in domains if site_key(d) in sites]
        missing = sorted(sites - {site_key(d) for d in found})
        shown = ", ".join(f"https://{d}" for d in found) or "none found on Stage"
        lines.append(f"- Sites: {shown}")
        if missing:
            lines.append(f"- Not a D11 site on Stage yet: {', '.join(missing)} (skip its sections and say so in the report; do not test elsewhere)")
    lines += ["", "| Tester | Sections |", "|---|---|"]
    for key, name in TESTERS:
        got = sorted(sections[key])
        lines.append(f"| {name} | {', '.join(got) if got else 'none'} |")
    lines += ["", "Changed: " + ", ".join(f"{k} ({v})" for k, v in sorted(labels.items()))]
    if domains:
        lines += ["", "<details><summary>All Stage sites</summary>", ""]
        lines += [f"- https://{d}" for d in domains]
        lines += ["", "</details>"]
    lines += [
        "",
        "Test only this commit, on Stage only. If the pull request's current "
        "commit is not the one above, do not test: a new run comes with the new commit.",
    ]
    return "\n".join(lines) + "\n"


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--files", required=True, help="file with one changed path per line")
    ap.add_argument("--map", default=MAP)
    ap.add_argument("--docs-only", action="store_true")
    ap.add_argument("--explain", action="store_true")
    ap.add_argument("--sha", default="")
    ap.add_argument("--domains", default="", help="Stage domains, comma or space separated")
    ap.add_argument("--run", default="", help="link to the deploy run")
    args = ap.parse_args()
    with open(args.files) as fh:
        files = [line.strip() for line in fh if line.strip()]
    data = load(args.map)
    if args.docs_only:
        print("true" if docs_only(data, files) else "false")
    elif args.explain:
        _, _, _, per_file = plan(data, files)
        for f, labels in per_file.items():
            print(f"{f}: {', '.join(labels)}")
    else:
        if not args.sha:
            ap.error("--sha is needed for the comment")
        print(comment(data, files, args.sha, re.split(r"[,\s]+", args.domains), args.run), end="")


if __name__ == "__main__":
    main()
