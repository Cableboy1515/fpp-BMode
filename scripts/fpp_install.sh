#!/bin/bash
# fpp-PlaylistSwap install. Safe to run repeatedly (Reinstall All / updates).
# FPP 10: no restartFlag needed - with a callbacks script present the Plugin
# Manager loads the plugin, and its commands, live (guidelines §2.8).
set -e
: "${FPPDIR:=/opt/fpp}"
. "${FPPDIR}/scripts/common"

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DATA="${MEDIADIR}/plugindata/fpp-PlaylistSwap"
LOG="${LOGDIR}/plugin-fpp-PlaylistSwap.log"

# python3 ships on the FPP image; guarded fallback for a hand-built Debian install.
command -v python3 >/dev/null 2>&1 || apt-get install -y python3

mkdir -p "$DATA"
[ -e "$LOG" ] || : > "$LOG"
# The controller runs as root from fppd and as the web user from the page.
chown fpp:fpp "$DATA" "$LOG" 2>/dev/null || true
chmod 0755 "$DATA"
chmod 0755 "${PLUGIN_DIR}/callbacks.sh" "${PLUGIN_DIR}"/commands/*.sh "${PLUGIN_DIR}/lib/swap.py"

echo "$(date '+%Y-%m-%d %H:%M:%S') INFO installed" >> "$LOG"
