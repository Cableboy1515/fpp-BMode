#!/bin/bash
. "$(dirname "$0")/common.sh"
# Question IDs are short hex strings; anything else is ignored.
case "$1" in
	*[!0-9a-fA-F]* | "") exit 0 ;;
esac
ps_spawn answer "$1" "${2:-No}"
exit 0
