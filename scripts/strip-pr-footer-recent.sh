#!/usr/bin/env bash
# Finds and removes AI-tool footers from recent pull requests: in the
# description and in every comment on the PR, wherever the footer sits (not
# only at the end). Run in the Acquia Cloud IDE terminal (Mike's gh login),
# from any folder or branch, or piped into bash:
#   bash scripts/strip-pr-footer-recent.sh             last 200 PRs, fix them
#   bash scripts/strip-pr-footer-recent.sh 500         last 500
#   bash scripts/strip-pr-footer-recent.sh 200 --dry   only list what it finds
# A line is removed when it is one of these:
#   "Generated with/by ..." naming Claude or Anthropic (with or without the
#   robot emoji, link or italics); "Co-Authored-By:" naming Claude, Anthropic
#   or noreply@anthropic.com; a line that is only a claude.ai or claude.com
#   link (session links); a "---" left dangling before a removed footer.
# Nothing else in the text changes. Commit messages can't be edited here.
# Safe to run again.
set -uo pipefail
COUNT="${1:-200}"
DRY=0; [ "${2:-}" = "--dry" ] || [ "${1:-}" = "--dry" ] && DRY=1
[ "${1:-}" = "--dry" ] && COUNT=200
REPO="${REPO:-MeckNC/D11}"
case "$COUNT" in ''|*[!0-9]*) echo "Usage: bash strip-pr-footer-recent.sh [how many, default 200] [--dry]"; exit 1;; esac

clean_text() {
  python3 -c '
import re, sys
text = sys.stdin.read()
ai = r"(?:claude|anthropic)"
patterns = [
  re.compile(r"^\W*(?:_|\*)?\s*(?:🤖\s*)?generated\s+(?:with|by)\b.*" + ai + r".*$", re.I),
  re.compile(r"^\W*co-authored-by:.*(?:" + ai + r"|noreply@anthropic\.com).*$", re.I),
  re.compile(r"^\W*<?https?://(?:www\.)?claude\.(?:ai|com)/\S*>?\W*$", re.I),
  re.compile(r"^\W*🤖.*" + ai + r".*$", re.I),
]
lines = text.split("\n")
keep = []
for line in lines:
  if any(p.search(line.strip()) for p in patterns):
    # drop a "---" rule (and blank lines) left right above the footer
    while keep and keep[-1].strip() == "":
      keep.pop()
    if keep and re.fullmatch(r"\s*-{3,}\s*", keep[-1]):
      keep.pop()
    continue
  keep.append(line)
print("\n".join(keep).rstrip())
'
}

same() { [ "$(printf '%s' "$1" | sed -e 's/[[:space:]]*$//')" = "$(printf '%s' "$2" | sed -e 's/[[:space:]]*$//')" ]; }

numbers=$(gh pr list -R "$REPO" --state all --limit "$COUNT" --json number --jq '.[].number') || { echo "Could not list pull requests (is gh logged in? try: gh auth status)"; exit 1; }
total=0; fixed=0; found=0; failed=()
for n in $numbers; do
  total=$((total + 1))
  # Description.
  if body=$(gh api "repos/$REPO/pulls/$n" --jq '.body // ""' 2>&1); then
    new=$(printf '%s' "$body" | clean_text)
    if ! same "$body" "$new"; then
      found=$((found + 1))
      if [ $DRY = 1 ]; then echo "#$n: footer in the description"
      else
        f=$(mktemp); printf '%s\n' "$new" > "$f"
        if gh pr edit "$n" -R "$REPO" --body-file "$f" >/dev/null 2>&1; then fixed=$((fixed + 1)); echo "#$n: description cleaned"; else failed+=("#$n"); echo "#$n: could not save the description"; fi
        rm -f "$f"
      fi
    fi
  else failed+=("#$n"); echo "#$n: could not read"; fi
  # Comments on the PR (conversation) and review comments on code.
  for kind in issues pulls; do
    ids=$(gh api --paginate "repos/$REPO/$kind/$n/comments" --jq '.[].id' 2>/dev/null) || continue
    for id in $ids; do
      cbody=$(gh api "repos/$REPO/$kind/comments/$id" --jq '.body // ""' 2>/dev/null) || continue
      cnew=$(printf '%s' "$cbody" | clean_text)
      same "$cbody" "$cnew" && continue
      found=$((found + 1))
      if [ $DRY = 1 ]; then echo "#$n: footer in comment $id"; continue; fi
      if [ -z "$cnew" ]; then cnew="(removed)"; fi
      if printf '%s' "$cnew" | gh api -X PATCH "repos/$REPO/$kind/comments/$id" -F body=@- >/dev/null 2>&1; then fixed=$((fixed + 1)); echo "#$n: comment $id cleaned"; else failed+=("#$n/$id"); echo "#$n: could not save comment $id"; fi
    done
  done
done
if [ $DRY = 1 ]; then
  echo "Checked $total PRs: $found footers found (nothing changed; run without --dry to remove them)."
else
  echo "Checked $total PRs: $found footers found, $fixed removed, ${#failed[@]} failed${failed:+ (${failed[*]})}."
fi
