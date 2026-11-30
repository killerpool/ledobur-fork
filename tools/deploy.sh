#!/usr/bin/env bash
# Upload selected files to the live server over SFTP.
#
#   tools/deploy.sh [-n] FILE...      upload the given files (paths relative to the repo root)
#   tools/deploy.sh [-n] --images     upload images/product-*.png, .webp and the -lrg.jpg zoom photos
#
#   -n   dry run: print what would be uploaded, connect to nothing
#
# Credentials come from .env (HOSTNAME, USERNAME, PASSWORD, PORT, DEPLOY_PATH = remote web root,
# relative to the SSH login directory, e.g. ledobur/public_html; falls back to PATH). .env is
# parsed, never sourced: its PATH key would
# otherwise replace the shell's PATH.
#
# Before overwriting, the current server copies are downloaded to .deploy-backups/<timestamp>/,
# so a deploy can be rolled back by running this script on the backed-up files.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

dry=0
files=()
while (($#)); do
  case "$1" in
    -n) dry=1 ;;
    --images) files+=(images/product-*.png images/product-*.webp images/product-*-lrg.jpg) ;;
    -h|--help) sed -n '2,15p' "$0"; exit 0 ;;
    *) files+=("$1") ;;
  esac
  shift
done
((${#files[@]})) || { echo "Nothing to deploy. Pass files or --images (see --help)." >&2; exit 1; }

# Never ship secrets, docs, tests or VCS data.
for f in "${files[@]}"; do
  case "$f" in
    /*|*..*) echo "Refusing path outside the repo: $f" >&2; exit 1 ;;
    .env|.git/*|config.json|docs/*|tests/*|tools/*|.deploy-backups/*|*/.DS_Store)
      echo "Refusing to deploy $f" >&2; exit 1 ;;
  esac
  [[ -f "$f" ]] || { echo "Not a file: $f" >&2; exit 1; }
done

env_get() { sed -n "s/^$1=//p" .env | head -n1 | sed -e 's/^["'\'']//' -e 's/["'\'']$//'; }
[[ -f .env ]] || { echo ".env not found in $ROOT" >&2; exit 1; }
HOST="$(env_get HOSTNAME)"; USER_="$(env_get USERNAME)"; PASS="$(env_get PASSWORD)"
PORT_="$(env_get PORT)"; REMOTE="$(env_get DEPLOY_PATH)"; REMOTE="${REMOTE:-$(env_get PATH)}"
PORT_="${PORT_:-22}"
for v in HOST USER_ PASS REMOTE; do [[ -n "${!v}" ]] || { echo ".env is missing ${v%_}" >&2; exit 1; }; done
REMOTE="${REMOTE%/}"

echo "Deploying ${#files[@]} file(s) to $USER_@$HOST:$REMOTE"
printf '  %s\n' "${files[@]}"
((dry)) && { echo "(dry run, nothing uploaded)"; exit 0; }

stamp="$(date +%Y%m%d-%H%M%S)"
backup="$ROOT/.deploy-backups/$stamp"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# Feed the password through SSH_ASKPASS so it never appears in argv or the terminal.
# BatchMode=no must come before -b: sftp -b turns batch mode on, which would disable password login.
cat >"$work/askpass" <<'EOF'
#!/bin/sh
printf '%s\n' "$DEPLOY_PASSWORD"
EOF
chmod 700 "$work/askpass"
export DEPLOY_PASSWORD="$PASS" SSH_ASKPASS="$work/askpass" SSH_ASKPASS_REQUIRE=force DISPLAY="${DISPLAY:-:0}"

ssh_opts=(-P "$PORT_" -o BatchMode=no -o StrictHostKeyChecking=accept-new -o PubkeyAuthentication=no
          -o PreferredAuthentications=keyboard-interactive,password -o NumberOfPasswordPrompts=1)

# 1. Back up the server copies ("-" prefix: a file missing on the server is not an error).
#    The first line checks the remote path really is the site root; sftp -b aborts if it is not.
mkdir -p "$backup"
{
  printf 'ls "%s/index.php"\n' "$REMOTE"
  for f in "${files[@]}"; do
    mkdir -p "$backup/$(dirname "$f")"
    printf -- '-get "%s/%s" "%s/%s"\n' "$REMOTE" "$f" "$backup" "$f"
  done
} >"$work/backup.batch"
sftp "${ssh_opts[@]}" -b "$work/backup.batch" "$USER_@$HOST" </dev/null >/dev/null
echo "Backed up server copies to .deploy-backups/$stamp"

# 2. Upload (each file to the same path under the remote web root).
{
  for f in "${files[@]}"; do
    printf 'put "%s" "%s/%s"\n' "$f" "$REMOTE" "$f"
  done
} >"$work/upload.batch"
sftp "${ssh_opts[@]}" -b "$work/upload.batch" "$USER_@$HOST" </dev/null
echo "Done: ${#files[@]} file(s) uploaded."
