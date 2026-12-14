# Helpers for the MEO Stage workflows (deploy-meo-stage.yml,
# rollback-meo-stage.yml, stage-site.yml): a shell and Drush on Stage (or
# Dev: set MEO_SSH and MEO_TARGET=dev) over SSH, and code deploys by Git push. Source it in a workflow step: . scripts/meo-stage-lib.sh
#
# Why not Acquia CLI's API commands: MEO is an Acquia codebase, and Cloud
# API tokens (even ones made by an account that can see MEO) do not list it,
# so api:environments:* and remote:drush fail from GitHub (Dec. 1, 2026).
# SSH and Git use the deploy key (MEO_SSH_PRIVATE_KEY) and the pinned host
# keys (MEO_KNOWN_HOSTS) instead.

MEO_SSH="${MEO_SSH:-mecklenburgmeo.stage@mecklenburgmeostage.ssh.prod.acquia-sites.com}"
MEO_ROOT="${MEO_ROOT:-/var/www/html}"
# The file each deploy adds on top of the commit, so the run can tell when
# Stage is running it.
MEO_MARK=".meo-deploy"

# A command on Stage (one string, run by Stage's shell). No stdin, so it
# can run inside "while read" loops and in the background.
stage_sh() {
  ssh -n -o BatchMode=yes -o ServerAliveInterval=30 "$MEO_SSH" "$1"
}

# Drush on Stage from the code root: stage_drush --uri=https://x updb -y
stage_drush() {
  stage_sh "cd $MEO_ROOT && drush $(printf '%q ' "$@")"
}

# Every host name in Stage's sites.php, one per line (empty if there is none).
stage_domains() {
  local code='$sites = []; @include "sites.php"; foreach (array_keys($sites) as $h) { echo $h, PHP_EOL; }'
  stage_sh "cd $MEO_ROOT/docroot/sites && php -r $(printf '%q' "$code")" | sort -u
}

# The commit a branch points to in MEO's Git (empty if there is no such branch).
meo_branch_sha() {
  git ls-remote meo "refs/heads/$1" | awk '{print $1}'
}

# Deploy commit $1 to Stage by pushing it to branch $2, the branch Stage runs
# (Acquia deploys a push to that branch by itself). A commit on top adds
# $MEO_MARK holding $1, and the run waits until Stage serves that file.
# $3: tag prefix (stage or stage-rollback).
# Dec. 11, 2026: the commit has the branch's current tip as its first parent
# (and $1 as its second), with exactly $1's files plus the marker, so the
# push only adds to the branch. Forced pushes (each deploy replacing the
# branch) stopped deploying on their own: Stage ran them only after someone
# clicked Switch code in Acquia.
meo_push_and_wait() {
  local sha="$1" branch="$2" prefix="$3" top tree prev waited=0
  git -c user.name="MEO Stage deploy" -c user.email="noreply@mecklenburgcountync.gov" \
    worktree add -q --detach "$RUNNER_TEMP/meo-push" "$sha"
  printf '%s\n' "$sha" > "$RUNNER_TEMP/meo-push/$MEO_MARK"
  git -C "$RUNNER_TEMP/meo-push" add -f "$MEO_MARK"
  tree=$(git -C "$RUNNER_TEMP/meo-push" write-tree)
  git worktree remove --force "$RUNNER_TEMP/meo-push"
  prev=""
  if git fetch -q meo "refs/heads/$branch" 2>/dev/null; then
    prev=$(git rev-parse -q --verify FETCH_HEAD^{commit} || true)
  fi
  if [ -n "$prev" ]; then
    top=$(GIT_AUTHOR_NAME="MEO Stage deploy" GIT_AUTHOR_EMAIL="noreply@mecklenburgcountync.gov" \
      GIT_COMMITTER_NAME="MEO Stage deploy" GIT_COMMITTER_EMAIL="noreply@mecklenburgcountync.gov" \
      git commit-tree "$tree" -p "$prev" -p "$sha" -m "Deploy $sha to ${MEO_TARGET:-stage}")
    # shellcheck disable=SC2086 # MEO_PUSH_FLAGS: "-v --progress" (verbose run)
    git push ${MEO_PUSH_FLAGS:-} meo "$top:refs/heads/$branch"
  else
    top=$(GIT_AUTHOR_NAME="MEO Stage deploy" GIT_AUTHOR_EMAIL="noreply@mecklenburgcountync.gov" \
      GIT_COMMITTER_NAME="MEO Stage deploy" GIT_COMMITTER_EMAIL="noreply@mecklenburgcountync.gov" \
      git commit-tree "$tree" -p "$sha" -m "Deploy $sha to ${MEO_TARGET:-stage}")
    # shellcheck disable=SC2086 # MEO_PUSH_FLAGS: "-v --progress" (verbose run)
    git push ${MEO_PUSH_FLAGS:-} meo "$top:refs/heads/$branch"
  fi
  git push ${MEO_PUSH_FLAGS:-} meo "$top:refs/tags/$prefix-$(date -u +%Y%m%d-%H%M)-${sha:0:9}"
  echo "Pushed $sha to $branch; waiting for ${MEO_TARGET:-stage} to run it."
  # Up to 20 minutes.
  while [ "$waited" -lt 1200 ]; do
    if [ "$(stage_sh "cat $MEO_ROOT/$MEO_MARK 2>/dev/null" || true)" = "$sha" ]; then
      echo "${MEO_TARGET:-stage} is running $sha (after ${waited}s)."
      return 0
    fi
    sleep 20; waited=$((waited + 20))
  done
  echo "::error::${MEO_TARGET:-stage} did not start running $sha within 20 minutes. Check the task log in Acquia (Codebases > mecklenburgmeo > Environments), and that the environment runs the branch $branch."
  return 1
}

# Stage's private files folder, /mnt/files/<group>.<env> (the SSH user is
# <group>.<env>), where secrets.settings.php and the backups live.
stage_files() {
  echo "/mnt/files/${MEO_SSH%%@*}"
}
