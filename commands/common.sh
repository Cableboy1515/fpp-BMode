#!/bin/bash
# Shared by the command scripts. fppd runs FPP Commands synchronously and
# waits for the script, so this only starts the controller, detached, and
# returns. fppd passes a minimal environment (MEDIADIR, FPPDIR, SCRIPTDIR):
# set PATH ourselves.
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
: "${MEDIADIR:=/home/fpp/media}"
export MEDIADIR LOGDIR="${MEDIADIR}/logs"
PS_LIB="$(cd "$(dirname "${BASH_SOURCE[0]}")/../lib" && pwd)"
ps_spawn() {
	setsid python3 "${PS_LIB}/swap.py" "$@" </dev/null >/dev/null 2>&1 &
}
