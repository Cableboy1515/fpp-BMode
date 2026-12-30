#!/bin/bash
#
# fpp-BMode callbacks. fppd waits for this script on its main loop,
# so it only starts the controller detached and returns. Startup also
# starts the condition monitor; shutdown stops it.
#
#   callbacks.sh --list
#   callbacks.sh --type playlist --data JSON
#   callbacks.sh --type lifecycle startup|shutdown
PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO="fpp-BMode"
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
		# Nothing to do until the plugin has been set up.
		[ -s "${MEDIADIR}/config/plugin.${REPO}.json" ] || exit 0
		case "$2" in
			playlist) spawn event ;;
			lifecycle)
				case "$3" in
					startup) spawn startup ;;
					"shutdown")
						# Stop our monitor (only if the PID really is it).
						PIDF="${MEDIADIR}/plugindata/${REPO}/monitor.pid"
						if [ -r "$PIDF" ]; then
							read -r pid < "$PIDF"
							case "$(tr '\0' ' ' < "/proc/${pid}/cmdline" 2>/dev/null)" in
								*swap.py\ monitor*) kill "$pid" 2>/dev/null ;;
							esac
						fi
						;;
				esac
				;;
		esac
		;;
esac
exit 0
