#!/usr/bin/env bash
# Run only in fresh disposable sites. Nothing from the repository is mounted for replacement.
set -euo pipefail
cd "$(dirname "$0")"
wp=${1:-7.1.5}
php=${2:-8.3}
mode=${3:-both}
[[ "$wp" =~ ^7\.[0-9]+\.[0-9]+$ && "$php" =~ ^8\.[3-9]$ && "$mode" =~ ^(single|network|both|tour)$ ]]
node -e 'require("playwright")'
export UPDATES_IMAGE="${UPDATES_IMAGE:-wordpress:php${php}-apache}"
export UPDATES_DB_PASSWORD="$(openssl rand -hex 32)" COMPAT_BROWSER_PASSWORD="$(openssl rand -hex 24)"
private=$(mktemp -d "${TMPDIR:-/tmp}/gigpress-updates-XXXXXX")
# Apache must be able to read the mount on Linux. Keep its parent private on the host.
export UPDATES_WORK="$private/releases"
mkdir -m 755 "$UPDATES_WORK"
export COMPOSE_FILE="$PWD/compose.yaml"
project="gigpress_updates_${RANDOM}_$$_$(date +%s)"
export COMPOSE_PROJECT_NAME="$project"
cleanup() {
    local rc=$?
    trap - EXIT INT TERM
    docker compose down -v --remove-orphans >&2 || rc=1
    [[ -z "$(docker volume ls -q --filter "label=com.docker.compose.project=$project")" ]] || rc=1
    [[ -z "$(docker ps -aq --filter "label=com.docker.compose.project=$project")" ]] || rc=1
    rm -rf -- "$private"
    exit "$rc"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
python3 -B fixtures.py "$UPDATES_WORK" >&2
export UPDATES_LEGACY="$(jq -er .legacy "$UPDATES_WORK/transition.json")"
chmod 644 "$UPDATES_WORK"/*.zip "$UPDATES_WORK"/*.json
export COMPAT_EXPECTED_WP_VERSION="$wp"
for kind in tour single network; do
    [[ "$mode" == both || "$mode" == "$kind" ]] || continue
    docker compose up -d --wait --wait-timeout 120 >&2
    port=$(docker compose port wordpress 80)
    [[ "$port" =~ ^127\.0\.0\.1:[0-9]+$ ]]
    export COMPAT_BROWSER_URL="http://$port"
    if [[ -n "${COMPAT_CORE_DIR:-}" ]]; then
        docker compose exec -T wordpress sh -ec 'cat > /tmp/core.tar.gz' < "$COMPAT_CORE_DIR/wordpress-$wp.tar.gz"
    fi
    docker compose exec -T -e COMPAT_EXPECTED_WP_VERSION -e UPDATES_LEGACY wordpress sh -ec '
        for n in $(seq 1 60); do [ -f wp-config.php ] && break; sleep 1; done
        test -f wp-config.php
        current=$(php -r "require \"wp-includes/version.php\"; echo \$wp_version;")
        if [ -s /tmp/core.tar.gz ] || [ "$current" != "$COMPAT_EXPECTED_WP_VERSION" ]; then
            test -s /tmp/core.tar.gz || curl -fsSL "https://wordpress.org/wordpress-$COMPAT_EXPECTED_WP_VERSION.tar.gz" -o /tmp/core.tar.gz
            rm -rf wp-admin wp-includes
            tar -xzf /tmp/core.tar.gz --strip-components=1 --exclude="wordpress/wp-content" -C /var/www/html
        fi
        mkdir -p wp-content/mu-plugins
        cp /compat/updates/transport.php wp-content/mu-plugins/gigpress-releases.php
        php -r "\$zip = new ZipArchive(); if (\$zip->open(\"/releases/gigpress-$UPDATES_LEGACY.zip\") !== true || !\$zip->extractTo(\"wp-content/plugins\")) exit(1);"
        chown -R www-data:www-data wp-content
    '
    docker compose exec -T -e COMPAT_BROWSER_URL -e COMPAT_BROWSER_PASSWORD -e COMPAT_EXPECTED_WP_VERSION \
        -e COMPAT_BROWSER_MODE=seed wordpress php /compat/browser-bootstrap.php | jq -e '.status == "PASS"' >/dev/null
    if [[ "$kind" == tour && "$mode" == both ]]; then
        # The next site receives only the data file and sanitized comparisons.
        node browser.cjs tour > "$UPDATES_WORK/tour.json"
    else
        node browser.cjs "$kind" "$mode"
    fi
    docker compose down -v --remove-orphans >&2
done
