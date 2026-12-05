#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Waldo Production Smart Deploy Script
# Connects via SSH alias `sumn` (~/.ssh/config), activates the `waldo` shell
# alias (Node 22 virtualenv + /home/suminshr/waldo), pulls `main`, inspects
# changed files between OLD_HEAD and NEW_HEAD, and runs only the required
# Composer, migration, and Vite build steps, finishing with `optimize:clear`
# and `optimize`.
#
# Usage:
#   ./scripts/deploy.sh               # Auto-detect required steps from git diff
#   ./scripts/deploy.sh --with-build  # Force npm run build on server
#   ./scripts/deploy.sh --skip-build  # Skip npm run build even if UI changed
# ==============================================================================

SSH_HOST="${DEPLOY_SSH_HOST:-sumn}"
BRANCH="${DEPLOY_BRANCH:-main}"

FORCE_BUILD=false
SKIP_BUILD=false

for arg in "$@"; do
    case "$arg" in
        --with-build) FORCE_BUILD=true ;;
        --skip-build) SKIP_BUILD=true ;;
        -h|--help)
            sed -n '3,16p' "$0"
            exit 0
            ;;
        *)
            echo "Unknown option: $arg" >&2
            exit 1
            ;;
    esac
done

info()  { printf "\033[1;34m[deploy]\033[0m %s\n" "$*"; }
ok()    { printf "\033[1;32m[  ok  ]\033[0m %s\n" "$*"; }
skip()  { printf "\033[0;33m[ skip ]\033[0m %s\n" "$*"; }

info "Connecting to ${SSH_HOST} (alias: waldo, branch: ${BRANCH})..."

REMOTE_META=$(ssh -o BatchMode=yes -o ConnectTimeout=15 "$SSH_HOST" bash -s -- "$BRANCH" <<'EOF'
set -euo pipefail
shopt -s expand_aliases
[ -f ~/.bashrc ] && source ~/.bashrc
waldo

BRANCH="$1"
OLD_HEAD=$(git rev-parse HEAD)
git fetch origin "$BRANCH" --quiet
NEW_HEAD=$(git rev-parse "origin/$BRANCH")

if [ "$OLD_HEAD" != "$NEW_HEAD" ]; then
    git pull --ff-only origin "$BRANCH"
    CHANGED_FILES=$(git diff --name-only "$OLD_HEAD" "$NEW_HEAD")
else
    CHANGED_FILES=""
fi

echo "OLD_HEAD=$OLD_HEAD"
echo "NEW_HEAD=$NEW_HEAD"
echo "---CHANGED_FILES_START---"
printf "%s\n" "$CHANGED_FILES"
echo "---CHANGED_FILES_END---"
EOF
)

OLD_HEAD=$(printf "%s\n" "$REMOTE_META" | awk -F= '/^OLD_HEAD=/{print $2}')
NEW_HEAD=$(printf "%s\n" "$REMOTE_META" | awk -F= '/^NEW_HEAD=/{print $2}')
CHANGED_FILES=$(printf "%s\n" "$REMOTE_META" | sed -n '/^---CHANGED_FILES_START---$/,/^---CHANGED_FILES_END---$/{//!p;}' | sed '/^$/d')

if [ "$OLD_HEAD" = "$NEW_HEAD" ]; then
    ok "Server already up to date at ${NEW_HEAD:0:7}."
else
    ok "Pulled ${OLD_HEAD:0:7} -> ${NEW_HEAD:0:7}"
fi

# Detect required steps from changed files
NEED_COMPOSER=false
NEED_FILAMENT_ASSETS=false
NEED_MIGRATE=false
NEED_NPM_INSTALL=false
NEED_VITE_BUILD=false

if [ -n "$CHANGED_FILES" ]; then
    if printf "%s\n" "$CHANGED_FILES" | grep -qE '^composer\.(json|lock)$'; then
        NEED_COMPOSER=true
        if printf "%s\n" "$CHANGED_FILES" | grep -qE '^composer\.lock$'; then
            NEED_FILAMENT_ASSETS=true
        fi
    fi

    if printf "%s\n" "$CHANGED_FILES" | grep -qE '^database/migrations/'; then
        NEED_MIGRATE=true
    fi

    if printf "%s\n" "$CHANGED_FILES" | grep -qE '^package(-lock)?\.json$'; then
        NEED_NPM_INSTALL=true
        NEED_VITE_BUILD=true
    fi

    if printf "%s\n" "$CHANGED_FILES" | grep -qE '^(resources/(css|js|views)/|app/(Filament|Livewire)/|vite\.config\.|postcss\.config\.|tailwind\.config\.)'; then
        NEED_VITE_BUILD=true
    fi
fi

if [ "$FORCE_BUILD" = true ]; then
    NEED_VITE_BUILD=true
fi
if [ "$SKIP_BUILD" = true ]; then
    NEED_VITE_BUILD=false
fi

info "Executing required server tasks..."
ssh -o BatchMode=yes "$SSH_HOST" bash -s -- \
    "$NEED_COMPOSER" \
    "$NEED_FILAMENT_ASSETS" \
    "$NEED_MIGRATE" \
    "$NEED_NPM_INSTALL" \
    "$NEED_VITE_BUILD" <<'EOF'
set -euo pipefail
shopt -s expand_aliases
[ -f ~/.bashrc ] && source ~/.bashrc
waldo

NEED_COMPOSER="$1"
NEED_FILAMENT_ASSETS="$2"
NEED_MIGRATE="$3"
NEED_NPM_INSTALL="$4"
NEED_VITE_BUILD="$5"

if [ "$NEED_COMPOSER" = "true" ]; then
    echo "-> composer install --no-dev --optimize-autoloader"
    composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "-> [skip] composer unchanged"
fi

if [ "$NEED_FILAMENT_ASSETS" = "true" ]; then
    echo "-> php artisan filament:assets"
    php artisan filament:assets --no-interaction
fi

if [ "$NEED_MIGRATE" = "true" ]; then
    echo "-> php artisan migrate --force"
    php artisan migrate --force --no-interaction
else
    echo "-> [skip] no migration changes"
fi

if [ "$NEED_NPM_INSTALL" = "true" ]; then
    echo "-> npm ci"
    npm ci --no-audit --no-fund
fi

if [ "$NEED_VITE_BUILD" = "true" ]; then
    echo "-> npm run build"
    npm run build
else
    echo "-> [skip] no frontend/asset changes"
fi

if [ ! -L public/storage ]; then
    echo "-> php artisan storage:link"
    php artisan storage:link --no-interaction || true
fi

echo "-> php artisan optimize:clear"
php artisan optimize:clear

echo "-> php artisan optimize"
php artisan optimize
EOF

ok "Deployment complete! (${NEW_HEAD:0:7})"
