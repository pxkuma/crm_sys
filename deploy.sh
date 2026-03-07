#!/bin/bash
# ============================================================
#  CRM Deploy Script
#  Run from inside /home/satyam/crm/code/
#  Usage:
#    ./deploy.sh                  → commit + push + deploy to VM
#    ./deploy.sh --build          → also rebuilds React before pushing
#    ./deploy.sh --build-only     → only rebuild React (no push/deploy)
# ============================================================
set -e

REPO_DIR="$(cd "$(dirname "$0")" && pwd)"
REACT_DIR="$REPO_DIR/react-frontend"
VM_USER="satyam"
VM_HOST="20.2.235.127"
VM_KEY="/home/satyam/Documents/crm_ssh/satyam.pem"
BUILD_REACT=false

for arg in "$@"; do
  case $arg in
    --build) BUILD_REACT=true ;;
    --build-only)
      echo "[React] Building..."
      cd "$REACT_DIR" && npm run build
      cp -r "$REACT_DIR/dist/." "$REPO_DIR/app/"
      echo "[React] Build done → app/ updated"
      exit 0
      ;;
  esac
done

cd "$REPO_DIR"

# ── Step 1: Build React (optional) ─────────────────────────
if [ "$BUILD_REACT" = true ]; then
  echo "[1/4] Building React frontend..."
  cd "$REACT_DIR" && npm run build
  cp -r "$REACT_DIR/dist/." "$REPO_DIR/app/"
  cd "$REPO_DIR"
  echo "      → app/ updated with fresh build"
else
  echo "[1/4] Skipping React build (use --build to rebuild)"
fi

# ── Step 2: Commit all changes ──────────────────────────────
echo "[2/4] Staging and committing..."
git add -A

if git diff --cached --quiet; then
  echo "      → Nothing to commit, working tree clean"
else
  git diff --cached --stat
  read -p "      Commit message: " MSG
  [ -z "$MSG" ] && MSG="Deploy update $(date '+%Y-%m-%d %H:%M')"
  git commit -m "$MSG"
fi

# ── Step 3: Push to GitHub ──────────────────────────────────
echo "[3/4] Pushing to GitHub (origin main)..."
git push origin main
echo "      → Pushed!"

# ── Step 4: Deploy on VM ────────────────────────────────────
echo "[4/4] Deploying on VM..."
ssh -i "$VM_KEY" "$VM_USER@$VM_HOST" "sudo bash /home/satyam/deploy.sh"

echo ""
echo "✓ All done! Changes are live at https://crm.handwriterspublication.com"
