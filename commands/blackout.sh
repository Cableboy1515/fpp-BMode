#!/bin/bash
. "$(dirname "$0")/common.sh"
ps_spawn dark black "${1:-}" "${2:-Now}" "${3:-Manual}"
exit 0
