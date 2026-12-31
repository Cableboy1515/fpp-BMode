#!/bin/bash
. "$(dirname "$0")/common.sh"
ps_spawn dark restore "${1:-All}" "" "${2:-Manual}"
exit 0
