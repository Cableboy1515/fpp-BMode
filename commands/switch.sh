#!/bin/bash
. "$(dirname "$0")/common.sh"
ps_spawn request enter "${1:-Default}" "${2:-Manual}" "${3:-All}" "${4:-}" "${5:-}"
exit 0
