#!/bin/bash
#
# fpp-PlaylistSwap callbacks. fppd waits for this script on its main loop,
# so it only starts the controller detached and returns.
#
#   callbacks.sh --list
#   callbacks.sh --type playlist --data JSON
#   callbacks.sh --type lifecycle startup|shutdown
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="fpp-PlaylistSwap"
: "${MEDIADIR:=/home/fpp/media}"
export MEDIADIR

spawn() {
	setsid python3 "${PLUGIN_DIR}/lib/swap.py" "$1" </dev/null >/dev/null 2>&1 &
}

case "$1" in
	--list)
		echo "playlist,lifecycle"
		;;
	--type)
		# Nothing to do until at least one playlist pair is set up.
		[ -s "${MEDIADIR}/config/plugin.${REPO}.json" ] || exit 0
		case "$2" in
			playlist) spawn event ;;
			lifecycle) [ "$3" = "startup" ] && spawn startup ;;
		esac
		;;
esac
exit 0
