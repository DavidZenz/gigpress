#!/usr/bin/env bash
# Shared setup for GitHub-hosted Ubuntu 24.04 runners.
set -euo pipefail

browser="${RUNNER_TEMP:?}/browser"
npm install --prefix "$browser" --no-audit --no-fund --ignore-scripts playwright@1.58.2
# The runner already has Chrome's shared libraries. Verify them before running tests.
"$browser/node_modules/.bin/playwright" install chromium
export NODE_PATH="$browser/node_modules"
node -e 'require("playwright").chromium.launch().then(browser => browser.close()).catch(e => { console.error(e); process.exitCode = 1; })'
echo "NODE_PATH=$NODE_PATH" >> "${GITHUB_ENV:?}"

# Use Ubuntu's signed archive for this install only. Leave runner sources intact.
sources="$RUNNER_TEMP/gigpress-ubuntu.list"
for suite in noble noble-updates noble-security; do
    echo "deb [signed-by=/usr/share/keyrings/ubuntu-archive-keyring.gpg] https://archive.ubuntu.com/ubuntu $suite main universe"
done > "$sources"
apt_options=(-o "Dir::Etc::sourcelist=$sources" -o 'Dir::Etc::sourceparts=-' -o 'Acquire::Retries=3')
sudo apt-get "${apt_options[@]}" update
sudo apt-get "${apt_options[@]}" install -y --no-install-recommends libreoffice-calc
soffice --version
