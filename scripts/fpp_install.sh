#!/bin/bash
# fpp-BMode install. Safe to run repeatedly (Reinstall All / updates).
# FPP 9 branch.
set -e
: "${FPPDIR:=/opt/fpp}"
. "${FPPDIR}/scripts/common"

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DATA="${MEDIADIR}/plugindata/fpp-BMode"
LOG="${LOGDIR}/plugin-fpp-BMode.log"

# python3 ships on the FPP image; guarded fallback for a hand-built Debian install.
command -v python3 >/dev/null 2>&1 || apt-get install -y python3

mkdir -p "$DATA"
[ -e "$LOG" ] || : > "$LOG"
# The controller runs as root from fppd and as the web user from the page.
chown fpp:fpp "$DATA" "$LOG" 2>/dev/null || true
chmod 0755 "$DATA"
chmod 0755 "${PLUGIN_DIR}/callbacks.sh" "${PLUGIN_DIR}"/commands/*.sh "${PLUGIN_DIR}/lib/swap.py"

# FPP 9 has no live plugin load: fppd only reads commands/descriptions.json
# at startup, so ask the Plugin Manager to offer a restart.
setSetting restartFlag 1

echo "$(date '+%Y-%m-%d %H:%M:%S') INFO installed" >> "$LOG"
