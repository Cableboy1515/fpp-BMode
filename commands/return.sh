#!/bin/bash
. "$(dirname "$0")/common.sh"
ps_spawn request return "${1:-Default}" "${2:-Manual}" "${3:-All}"
exit 0
