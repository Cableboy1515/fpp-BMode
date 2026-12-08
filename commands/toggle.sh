#!/bin/bash
. "$(dirname "$0")/common.sh"
ps_spawn request toggle "${1:-Default}" "${2:-Manual}"
exit 0
