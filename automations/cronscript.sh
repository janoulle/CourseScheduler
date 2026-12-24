#!/usr/bin/env bash
set -euo pipefail
if [[ ${COURSEPICKER_IMPORT_ENABLED:-0} != 1 ]]; then
    echo 'Full maintenance import is disabled pending schema, backup and recovery review' >&2
    exit 2
fi
coursepicker_root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
: "${COURSEPICKER_PHP:?Select the managed PHP executable matching .php-version}"
: "${COURSEPICKER_WORKDIR:?Select the existing CP_PATH working directory}"
coursepicker_expected=$(cat "$coursepicker_root/.php-version")
coursepicker_actual=$("$COURSEPICKER_PHP" -r 'echo PHP_VERSION;')
test "$coursepicker_actual" = "$coursepicker_expected" || { echo 'Select the repository PHP version before maintenance' >&2; exit 2; }
cd -- "$COURSEPICKER_WORKDIR"
COURSEPICKER_WORKDIR=$(pwd -P)
mkdir -p csvfiles
"$COURSEPICKER_PHP" "$coursepicker_root/automations/grabcsvfiles.php" --fetch-index "$COURSEPICKER_WORKDIR/staticReport.html"
"$COURSEPICKER_PHP" "$coursepicker_root/automations/grabcsvfiles.php" "$COURSEPICKER_WORKDIR/staticReport.html" "$COURSEPICKER_WORKDIR/csvfiles"
# Preserve raw CSV inputs. Only the rebuildable sorted/typeahead outputs change.
shopt -s nullglob
for coursepicker_csv in "$COURSEPICKER_WORKDIR"/csvfiles/course_offering*.csv; do
    coursepicker_name=${coursepicker_csv##*/}
    sort -t, -k 3,3d -k 4,4d -k 2,2n "$coursepicker_csv" > "csvfiles/sorted_$coursepicker_name"
    cut -d, -f3-5 "csvfiles/sorted_$coursepicker_name" | sort -u > "csvfiles/pre_tp_$coursepicker_name"
done
"$COURSEPICKER_PHP" "$coursepicker_root/automations/generateautocomplete.php"
"$COURSEPICKER_PHP" "$coursepicker_root/automations/loadcsvtodatabase.php"
