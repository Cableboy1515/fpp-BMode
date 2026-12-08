#!/bin/bash
# fpp-PlaylistSwap uninstall. Safe to run more than once; never fails.
: "${FPPDIR:=/opt/fpp}"
. "${FPPDIR}/scripts/common"

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"

if [ "${FPP_PLUGIN_REINSTALL:-0}" != "1" ]; then
	# Remove the helper playlist through FPP's API (bounded; skipped if fppd is down).
	if [ -f "${PLUGIN_DIR}/lib/swap.py" ]; then
		MEDIADIR="$MEDIADIR" LOGDIR="$LOGDIR" timeout 15 \
			python3 "${PLUGIN_DIR}/lib/swap.py" cleanup >/dev/null 2>&1 || true
	fi
	# Stop any sleeper (hold timer / schedule-end watcher) this plugin started.
	pkill -f "${PLUGIN_DIR}/lib/swap.py" 2>/dev/null || true
	rm -rf "${MEDIADIR}/plugindata/fpp-PlaylistSwap"
	rm -f "${MEDIADIR}/config/plugin.fpp-PlaylistSwap.json"
fi
exit 0
