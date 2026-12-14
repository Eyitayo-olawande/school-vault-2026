#!/bin/bash
# Pre-deploy safety check for schoolvault production SCP.
# Usage: bash .claude/deploy_check.sh <local_file> <remote_relative_path>
# Example: bash .claude/deploy_check.sh application/views/student/profile.php application/views/student/profile.php
#
# Exits 0 (safe to deploy) or 1 (potential overwrite — review required).

LOCAL="$1"
REMOTE_PATH="$2"
SSH_HOST="clemmyschools@nc-ph-1918-75.designstreamsltd.com"
SSH_PORT="2222"
SSH_KEY="$HOME/.ssh/id_ed25519_schoolvault"
REMOTE_BASE="~/schoolvault.clemmyschools.com"
MAIN_BRANCH_ROOT="/Applications/XAMPP/xamppfiles/htdocs/schoolvault"
TMPDIR_SAFE="/private/tmp/deploy_check_$$"
mkdir -p "$TMPDIR_SAFE"

if [[ -z "$LOCAL" || -z "$REMOTE_PATH" ]]; then
    echo "Usage: $0 <local_file> <remote_relative_path>"
    exit 1
fi

echo "=== Deploy safety check ==="
echo "Local:      $LOCAL"
echo "Remote:     $REMOTE_BASE/$REMOTE_PATH"
echo ""

# 1. Download current production file
PROD_FILE="$TMPDIR_SAFE/prod_$(basename "$REMOTE_PATH")"
scp -q -P "$SSH_PORT" -i "$SSH_KEY" "$SSH_HOST:$REMOTE_BASE/$REMOTE_PATH" "$PROD_FILE" 2>/dev/null
if [[ $? -ne 0 ]]; then
    echo "[INFO] File does not yet exist on production — first deploy, no overwrite risk."
    rm -rf "$TMPDIR_SAFE"
    exit 0
fi

# 2. Diff production vs local (what we're about to overwrite vs what we're sending)
echo "--- Production vs Local (lines only in production, would be LOST) ---"
PROD_ONLY=$(diff "$PROD_FILE" "$LOCAL" | grep "^<" | wc -l | tr -d ' ')
if [[ "$PROD_ONLY" -eq 0 ]]; then
    echo "    None — production has no lines our local file lacks."
else
    diff "$PROD_FILE" "$LOCAL" | grep "^<" | sed 's/^< /  PROD: /' | head -30
    echo ""
fi

# 3. Diff main branch vs local to identify lines in main but not worktree
MAIN_FILE="$MAIN_BRANCH_ROOT/$REMOTE_PATH"
if [[ -f "$MAIN_FILE" ]]; then
    MAIN_ONLY=$(diff "$MAIN_FILE" "$LOCAL" | grep "^<" | wc -l | tr -d ' ')
    echo "--- Main branch vs Local (lines in main but not in this worktree) ---"
    if [[ "$MAIN_ONLY" -eq 0 ]]; then
        echo "    None — worktree matches main branch on this file."
    else
        diff "$MAIN_FILE" "$LOCAL" | grep "^<" | sed 's/^< /  MAIN: /' | head -30
    fi
    echo ""
fi

rm -rf "$TMPDIR_SAFE"

if [[ "$PROD_ONLY" -gt 0 ]]; then
    echo "⚠  WARNING: Production has $PROD_ONLY line(s) that your local file will REMOVE."
    echo "   Review the diff above. If those lines should be kept, merge them first."
    echo "   Run with --force to skip this check and deploy anyway."
    [[ "$3" == "--force" ]] && exit 0
    exit 1
fi

echo "✓ Safe to deploy."
exit 0
