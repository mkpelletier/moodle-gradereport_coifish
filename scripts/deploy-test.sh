#!/usr/bin/env bash
#
# Deploy the plugin to the local ServBay Moodle sites, rebuild the AMD
# modules if their sources changed, then upgrade (version changed) or
# purge caches (version unchanged) on each site.
#
# Usage:  ./scripts/deploy-test.sh [53|50|both]
#
#   53    Moodle 5.3 (default): https://moodle53.local
#   50    Moodle 5.0, as in production: https://moodle50.local
#   both  5.3, then 5.0
#

set -euo pipefail

# ── Paths ──
PLUGIN_SRC="$(cd "$(dirname "$0")/.." && pwd)"
PHP="$(command -v php || true)" # ServBay's php, which picks the PHP version per project.

# Moodle 5.3 serves its code from public/; 5.0 does not.
MOODLE53_ROOT="/Users/mathieu/Sites/moodle/dev53"
MOODLE53_PLUGIN="public/grade/report/coifish"
MOODLE53_URL="https://moodle53.local"
MOODLE50_ROOT="/Users/mathieu/Sites/moodle/prod507"
MOODLE50_PLUGIN="grade/report/coifish"
MOODLE50_URL="https://moodle50.local"

# ── Colours ──
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m' # No colour.

TARGET="${1:-53}"
case "${TARGET}" in
    53|50|both) ;;
    *) echo "Usage: $0 [53|50|both]" >&2; exit 1 ;;
esac

if [ -z "${PHP}" ]; then
    echo "ERROR: php not found. Is ServBay running, with its aliases on the PATH?" >&2
    exit 1
fi

# Print the plugin version in a version.php file, or nothing if there is none.
plugin_version() {
    [ -f "$1" ] || return 0
    "${PHP}" -r "
        define('MOODLE_INTERNAL', true);
        define('MATURITY_ALPHA', 50);
        define('MATURITY_BETA', 100);
        define('MATURITY_RC', 150);
        define('MATURITY_STABLE', 200);
        \$plugin = new stdClass();
        require '$1';
        echo \$plugin->version;
    "
}

# Copy the source into a site.
sync_plugin() {
    rsync -a --delete \
        --exclude='.git' \
        --exclude='.github' \
        --exclude='scripts' \
        --exclude='node_modules' \
        --exclude='.DS_Store' \
        "${PLUGIN_SRC}/" "$1/"
}

# Rebuild the AMD modules if a source is newer than its build. They are built
# with the 5.3 site's Grunt and copied back to the repository, so every site
# gets the same build files.
build_amd() {
    local stale=""
    local src
    for src in "${PLUGIN_SRC}"/amd/src/*.js; do
        local build="${PLUGIN_SRC}/amd/build/$(basename "${src}" .js).min.js"
        if [ ! -f "${build}" ] || [ "${src}" -nt "${build}" ]; then
            stale="yes"
            break
        fi
    done
    if [ -z "${stale}" ]; then
        echo -e "${GREEN}AMD build files are up to date.${NC}"
        return
    fi
    echo -e "${YELLOW}JS source changed: rebuilding AMD modules with the 5.3 site's Grunt...${NC}"
    sync_plugin "${MOODLE53_ROOT}/${MOODLE53_PLUGIN}"
    (cd "${MOODLE53_ROOT}" && npx grunt amd --root="${MOODLE53_PLUGIN}")
    cp "${MOODLE53_ROOT}/${MOODLE53_PLUGIN}/amd/build/"*.js "${MOODLE53_ROOT}/${MOODLE53_PLUGIN}/amd/build/"*.map \
        "${PLUGIN_SRC}/amd/build/"
    echo -e "${GREEN}AMD build complete; build files copied back to the repository.${NC}"
}

# Deploy to one site: sync, then upgrade or purge caches.
deploy() {
    local label="$1" root="$2" plugin="$3" url="$4"
    local dest="${root}/${plugin}"

    echo -e "\n${CYAN}=== ${label} ===${NC}"
    if [ ! -f "${root}/config.php" ]; then
        echo "ERROR: no Moodle site at ${root}" >&2
        exit 1
    fi

    local oldversion newversion
    oldversion="$(plugin_version "${dest}/version.php")"
    newversion="$(plugin_version "${PLUGIN_SRC}/version.php")"
    echo -e "  Destination: ${dest}"
    echo -e "  Old version: ${oldversion:-(fresh install)}"
    echo -e "  New version: ${newversion}"

    echo -e "${YELLOW}Syncing plugin files...${NC}"
    sync_plugin "${dest}"
    echo -e "${GREEN}Files synced.${NC}"

    if [ "${oldversion}" != "${newversion}" ]; then
        echo -e "${YELLOW}Version changed: running the Moodle upgrade...${NC}"
        "${PHP}" "${root}/admin/cli/upgrade.php" --non-interactive
        echo -e "${GREEN}Upgrade complete.${NC}"
    else
        echo -e "${YELLOW}Version unchanged: purging caches...${NC}"
        "${PHP}" "${root}/admin/cli/purge_caches.php"
        echo -e "${GREEN}Caches purged.${NC}"
    fi
    echo -e "Open: ${CYAN}${url}/grade/report/coifish/index.php?id=<courseid>${NC}"
}

echo -e "${CYAN}=== CoIFish deploy & test ===${NC}"
echo -e "  Source: ${PLUGIN_SRC}"
echo -e "  PHP:    $("${PHP}" -r 'echo PHP_VERSION;')"

build_amd

if [ "${TARGET}" = "53" ] || [ "${TARGET}" = "both" ]; then
    deploy "Moodle 5.3" "${MOODLE53_ROOT}" "${MOODLE53_PLUGIN}" "${MOODLE53_URL}"
fi
if [ "${TARGET}" = "50" ] || [ "${TARGET}" = "both" ]; then
    deploy "Moodle 5.0 (as in production)" "${MOODLE50_ROOT}" "${MOODLE50_PLUGIN}" "${MOODLE50_URL}"
fi

echo -e "\n${GREEN}=== Deploy complete ===${NC}"
