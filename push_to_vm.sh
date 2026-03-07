#!/bin/bash
# ============================================================
#  Direct file sync to VM — NO GIT
#  Copies everything from local code/ to /var/www/html on VM
#  Skips: config/config.php, config/credentials.php, config/api_keys.php
#
#  Usage:
#    ./push_to_vm.sh              → sync all files to VM
#    ./push_to_vm.sh --build      → rebuild React first, then sync
#    ./push_to_vm.sh --dry-run    → preview what would change (no actual copy)
# ============================================================
set -e

LOCAL_DIR="$(cd "$(dirname "$0")" && pwd)/"
REACT_DIR="$(cd "$(dirname "$0")" && pwd)/react-frontend"
VM_USER="satyam"
VM_HOST="20.2.235.127"
VM_KEY="/home/satyam/Documents/crm_ssh/satyam.pem"
VM_DEST="/var/www/html/"
VM_TMP="/home/satyam/crm_deploy_tmp/"   # satyam owns this — no permission issue

DRY_RUN=false
BUILD_REACT=false

for arg in "$@"; do
  case $arg in
    --dry-run) DRY_RUN=true  ; echo "--- DRY RUN MODE (nothing will be copied) ---" ;;
    --build)   BUILD_REACT=true ;;
  esac
done

# ── Step 1: Optionally rebuild React ───────────────────────
if [ "$BUILD_REACT" = true ]; then
  echo "[1/3] Building React frontend..."
  cd "$REACT_DIR"
  npm run build
  cp -r "$REACT_DIR/dist/." "$LOCAL_DIR/app/"
  cd "$LOCAL_DIR"
  echo "      → app/ updated with fresh build"
else
  echo "[1/3] Skipping React build (use --build to rebuild)"
fi

# ── Step 2: Rsync to temp folder satyam owns ───────────────
echo "[2/3] Syncing files to VM staging folder..."
echo "      From : $LOCAL_DIR"
echo "      To   : $VM_USER@$VM_HOST:$VM_TMP"
echo ""

RSYNC_EXTRA=""
[ "$DRY_RUN" = true ] && RSYNC_EXTRA="--dry-run"

rsync -avz --progress $RSYNC_EXTRA \
  -e "ssh -i $VM_KEY" \
  --exclude='.git/' \
  --exclude='.aider*' \
  --exclude='node_modules/' \
  --exclude='react-frontend/' \
  --exclude='config/config.php' \
  --exclude='config/credentials.php' \
  --exclude='config/api_keys.php' \
  --exclude='api/receive_lead.php' \
  "$LOCAL_DIR" \
  "$VM_USER@$VM_HOST:$VM_TMP"

if [ "$DRY_RUN" = true ]; then
  echo ""
  echo "--- Dry run complete. Run without --dry-run to apply. ---"
  exit 0
fi

# ── Step 3: SSH in, sudo-copy to webroot, fix perms ────────
echo ""
echo "[3/3] Moving files to /var/www/html and fixing permissions..."
echo "      (you may be prompted for your sudo password)"

ssh -t -i "$VM_KEY" "$VM_USER@$VM_HOST" "
  echo '  → Copying to webroot...'
  sudo cp -r ${VM_TMP}. ${VM_DEST}

  echo '  → Fixing ownership...'
  sudo chown -R www-data:www-data ${VM_DEST}
  sudo chmod -R 755 ${VM_DEST}

  echo '  → Reloading nginx + php-fpm...'
  sudo systemctl reload nginx
  sudo systemctl reload php8.3-fpm 2>/dev/null || true

  echo '  → Cleaning up staging folder...'
  rm -rf ${VM_TMP}

  echo ''
  echo 'VM deployment complete!'
"

echo ""
echo "✓ Done! Site is live at https://crm.handwriterspublication.com"
