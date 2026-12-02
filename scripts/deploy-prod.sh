#!/usr/bin/env bash
# Uploads theme files to the live site (www.studiospira.it) over FTP.
#
#   scripts/deploy-prod.sh              files changed since the last prod deploy
#   scripts/deploy-prod.sh --dry-run    only list them
#   scripts/deploy-prod.sh FILE...      these files only (paths relative to the theme)
#
# Login comes from ~/.netrc (machine studiospira.it), written by the user: the
# password never appears here. The FTP account opens in wp-content/themes/.
# The commit of the last deploy is kept in .deploy-prod-last (not in git).
# Every file is read back from the server and compared before the deploy counts.

set -euo pipefail
cd "$(dirname "$0")/.."

HOST="studiospira.it"
BASE="ftp://$HOST/studiospira-theme"
LAST_FILE=".deploy-prod-last"
CURL=(curl -sS --netrc --ftp-port - --connect-timeout 20 --max-time 120)

DRY=0
if [[ "${1:-}" == "--dry-run" ]]; then DRY=1; shift; fi

# what the live site runs on: no sources, docs, tooling
is_runtime() {
    case "$1" in
        src/*|docs/*|scripts/*|node_modules/*|.*|*/.*|package*.json|README.md) return 1 ;;
        *.php|main.js|style.css|dist/*.css|assets/*) return 0 ;;
        *) return 1 ;;
    esac
}

files=()
if (( $# )); then
    files=("$@")
else
    [[ -f "$LAST_FILE" ]] || { echo "No $LAST_FILE: pass the files, or create it with the commit prod is on."; exit 1; }
    last=$(cat "$LAST_FILE")
    while IFS= read -r f; do
        [[ -f "$f" ]] && is_runtime "$f" && files+=("$f")
    done < <(git diff --name-only "$last" HEAD)
    # dist/ isn't in git: compiled CSS goes up whenever the SCSS changed
    if git diff --name-only "$last" HEAD | grep -q '^src/.*\.scss$'; then
        files+=(dist/style.css dist/main.css)
    fi
    deleted=$(git diff --name-only --diff-filter=D "$last" HEAD | while read -r f; do is_runtime "$f" && echo "$f"; done || true)
fi

(( ${#files[@]} )) || [[ -n "${deleted:-}" ]] || { echo "Nothing to deploy."; exit 0; }

if (( ${#files[@]} )) && [[ -n "$(git status --porcelain -- "${files[@]}" 2>/dev/null)" ]]; then
    echo "Uncommitted changes in files to deploy: commit them first."; git status --short -- "${files[@]}"; exit 1
fi

# helpers first, then the rest of inc/, then templates: each file only needs what's already up
sorted=$( (( ${#files[@]} )) && printf '%s\n' "${files[@]}" | sort -u \
    | awk '{print ($0 == "inc/template-tags.php" ? 0 : /^inc\// ? 1 : 2) "\t" $0}' | sort | cut -f2)

echo "Files for prod:"; echo "$sorted" | sed 's/^/  /'
[[ -n "${deleted:-}" ]] && { echo "To delete on prod:"; echo "$deleted" | sed 's/^/  /'; }
(( DRY )) && exit 0

tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
fail=0
# the host's FTP proxy drops a transfer now and then: up to 3 tries per file
while IFS= read -r f; do
    [[ -n "$f" ]] || continue
    ok=0
    for try in 1 2 3; do
        if "${CURL[@]}" --ftp-create-dirs -T "$f" "$BASE/$f" 2>/dev/null \
            && "${CURL[@]}" -o "$tmp/check" "$BASE/$f" 2>/dev/null \
            && cmp -s "$f" "$tmp/check"; then
            ok=1; break
        fi
        sleep 2
    done
    if (( ok )); then echo "  ok  $f"; else echo "  FAILED  $f"; fail=1; fi
done <<< "$sorted"

# files deleted in git go after the uploads, so nothing still points to them
if [[ -n "${deleted:-}" ]]; then
    while IFS= read -r f; do
        for try in 1 2 3; do
            "${CURL[@]}" -o /dev/null -Q "DELE studiospira-theme/$f" "ftp://$HOST/" 2>/dev/null && break
            sleep 2
        done
        if "${CURL[@]}" -o /dev/null "$BASE/$f" 2>/dev/null; then echo "  NOT DELETED  $f"; fail=1; else echo "  deleted  $f"; fi
    done <<< "$deleted"
fi

if (( fail )); then echo "Some files did not verify: prod may be half-updated."; exit 1; fi
(( $# )) || git rev-parse HEAD > "$LAST_FILE"
echo "Deployed and verified."
