#!/usr/bin/env bash
# fix-cms-permissions.sh — Prueft (und repariert auf Wunsch) Eigentuemer/Gruppe
# und Rechte in einer WikiWise-CMS-Installation.
#
# Zielzustand (wie in AGENTS.md / Deploy ueblich):
#   - Eigentuemer:  dein Benutzer ODER der Webserver-User (www-data) —
#                   beide muessen schreiben koennen; Dateien, die der
#                   Webserver selbst anlegt, gehoeren ihm automatisch.
#   - Gruppe:       www-data (per Parameter aenderbar)
#   - Ordner:       2775 (setgid: neue Dateien erben die Gruppe, Gruppe darf schreiben)
#   - Dateien:      664  (Gruppe darf schreiben; CMS-Dateien sind nicht ausfuehrbar)
#   - .sh-Dateien:  775
#   - .git/ wird ignoriert.
#
# Nur pruefen (Standard, aendert nichts):
#   ./fix-cms-permissions.sh /var/www/html/cms-wikiwise-marjan
#
# Reparieren:
#   ./fix-cms-permissions.sh --fix /var/www/html/cms-wikiwise-marjan
#
# Nur anzeigen, was --fix tun wuerde:
#   ./fix-cms-permissions.sh --fix --dry-run /var/www/html/cms-wikiwise-marjan
#
# Andere Installation (z. B. Live mit cms:cms):
#   ./fix-cms-permissions.sh --owner cms --group cms --service-user cms --fix /home/cms/public_html
#
# Exit-Code: 0 = alles in Ordnung, 1 = Abweichungen gefunden / Fehler.

set -u

MODE=check
ROOT=""
OWNER="${USER:-$(id -un)}"
SERVICE_USER="www-data"
GROUP=""

usage() {
  sed -n '2,33p' "$0" | sed 's/^# \{0,1\}//'
}

while [ $# -gt 0 ]; do
  case "$1" in
    --fix) MODE=fix ;;
    --check) MODE=check ;;
    --dry-run) MODE=dry-run ;;
    --owner) shift; OWNER="${1:?--owner braucht einen Wert}" ;;
    --service-user|--web-user) shift; SERVICE_USER="${1:?--service-user braucht einen Wert}" ;;
    --group) shift; GROUP="${1:?--group braucht einen Wert}" ;;
    -h|--help) usage; exit 0 ;;
    --) shift; [ $# -gt 0 ] && ROOT="$1" ;;
    -*) echo "Unbekannte Option: $1" >&2; exit 2 ;;
    *) [ -z "$ROOT" ] && ROOT="$1" || { echo "Zwei Pfade angegeben: $ROOT und $1" >&2; exit 2; } ;;
  esac
  shift
done

[ -n "$ROOT" ] || ROOT="$(pwd)"
[ -n "$GROUP" ] || GROUP="$SERVICE_USER"
[ -d "$ROOT" ] || { echo "FEHLER: Ordner nicht gefunden: $ROOT" >&2; exit 2; }
ROOT="$(cd "$ROOT" && pwd)"

# Sicherheitsnetz: nur in einem echten CMS-Ordner laufen.
if [ ! -f "$ROOT/index.php" ] || [ ! -f "$ROOT/app/bootstrap.php" ]; then
  echo "FEHLER: $ROOT sieht nicht wie ein WikiWise-CMS-Ordner aus" >&2
  echo "(erwartet: index.php und app/bootstrap.php). Mit --force geht es trotzdem." >&2
  exit 2
fi

for u in "$OWNER" "$SERVICE_USER"; do
  id "$u" >/dev/null 2>&1 || { echo "FEHLER: Benutzer existiert nicht: $u" >&2; exit 2; }
done
getent group "$GROUP" >/dev/null 2>&1 || { echo "FEHLER: Gruppe existiert nicht: $GROUP" >&2; exit 2; }

SUDO=""
if [ "$(id -u)" -ne 0 ]; then
  command -v sudo >/dev/null 2>&1 && SUDO="sudo"
fi

issues=0
checked_dirs=0
checked_files=0
declare -a fix_owns=() fix_chmods=()

owner_ok() {
  [ "$1" = "$OWNER" ] || [ "$1" = "$SERVICE_USER" ]
}

note() {
  issues=$((issues + 1))
  if [ "$issues" -le 100 ]; then
    printf '%s\n' "$1"
  elif [ "$issues" -eq 101 ]; then
    echo "... (weitere Abweichungen werden nicht einzeln gelistet)"
  fi
}

check_entry() {
  local path="$1" kind="$2"
  local st owner group mode
  st="$(stat -c '%U %G %a' "$path" 2>/dev/null)" || return 0
  owner="$(printf '%s' "$st" | cut -d' ' -f1)"
  group="$(printf '%s' "$st" | cut -d' ' -f2)"
  mode="$(printf '%s' "$st" | cut -d' ' -f3)"
  local m3="$mode"
  if [ "${#m3}" -eq 4 ]; then m3="${m3:1}"; fi
  local od="${m3:0:1}" gd="${m3:1:1}"
  local want_fix
  if [ "$kind" = dir ]; then
    want_fix=2775; checked_dirs=$((checked_dirs + 1))
  else
    want_fix=664; checked_files=$((checked_files + 1))
    case "$path" in *.sh) want_fix=775 ;; esac
  fi
  # Funktionskriterien: Besitzer ist du oder der Webserver, Gruppe stimmt,
  # und die jeweils andere Seite kann schreiben (Gruppe-schreibbar bei deinem
  # Besitz, Eigentuemer-schreibbar beim Webserver). 775er Ordner ohne setgid
  # sind ok (2775 nur als Reparaturnormalform). .sh muss ausfuehrbar sein.
  local bad=""
  owner_ok "$owner" || bad="Besitzer=$owner (erwartet: $OWNER oder $SERVICE_USER)"
  [ "$group" = "$GROUP" ] || bad="${bad:+$bad, }Gruppe=$group (erwartet: $GROUP)"
  if [ "$owner" = "$SERVICE_USER" ]; then
    if [ $((od & 2)) -eq 0 ]; then bad="${bad:+$bad, }Webserver kann nicht schreiben (Modus $mode)"; fi
  else
    if [ $((gd & 2)) -eq 0 ]; then bad="${bad:+$bad, }Gruppe $GROUP kann nicht schreiben (Modus $mode)"; fi
  fi
  case "$path" in *.sh) case "$mode" in *x*) : ;; *) bad="${bad:+$bad, }Skript nicht ausfuehrbar (Modus $mode)" ;; esac ;; esac
  if [ -n "$bad" ]; then
    note "  $path — $bad"
    fix_owns+=("$path")
    fix_chmods+=("$path:$want_fix")
  fi
}

while IFS= read -r -d '' d; do check_entry "$d" dir; done < <(find "$ROOT" -name .git -prune -o -type d -print0 | sort -z)
while IFS= read -r -d '' f; do check_entry "$f" file; done < <(find "$ROOT" -name .git -prune -o -type f -print0 | sort -z)

echo "Geprueft: $checked_dirs Ordner, $checked_files Dateien in $ROOT"
echo "Erwartet: Besitzer $OWNER/$SERVICE_USER, Gruppe $GROUP, Webserver kann schreiben (Ordner 2775 / Dateien 664 als Reparaturziel, .sh: 775)"

if [ "$issues" -eq 0 ]; then
  echo "OK — keine Abweichungen."
  exit 0
fi

echo "Abweichungen: $issues"

if [ "$MODE" = check ]; then
  echo ""
  echo "Nur geprueft, nichts geaendert. Reparieren mit:"
  echo "  $0 --fix $ROOT"
  exit 1
fi

if [ "$MODE" = dry-run ]; then
  echo ""
  echo "Trockenlauf (--dry-run): es wurde nichts geaendert. Ausfuehren wuerde:"
  echo "  chown (Besitzer/Gruppe) fuer ${#fix_owns[@]} Eintraege, chmod fuer ${#fix_chmods[@]} Eintraege"
  echo "Starten mit:  $0 --fix $ROOT"
  exit 1
fi

# MODE=fix
if [ -n "$SUDO" ]; then
  echo ""
  echo "Setze Besitzer/Gruppe und Rechte (sudo wird ggf. nach dem Passwort fragen) ..."
else
  echo ""
  echo "Ohne sudo/root: Eigentuemer-Aenderungen koennen fehlschlagen."
fi

# chown in Batches (wenige Aufrufe), unabhaengig vom jeweiligen Skope.
printf '%s\0' "${fix_owns[@]}" | $SUDO xargs -0 -r chown "$OWNER:$GROUP" -- 2>/dev/null || true

# chmod paarweise: alle Dateien mit Zielmodus 664 bzw. 775, Ordner 2775.
chmod_batch() {
  local want="$1"; shift
  [ $# -eq 0 ] && return 0
  printf '%s\0' "$@" | $SUDO xargs -0 -r chmod "$want" -- 2>/dev/null || true
}
declare -a d2775=() f664=() f775=()
for pair in "${fix_chmods[@]}"; do
  p="${pair%:*}"; m="${pair##*:}"
  if [ -d "$p" ]; then d2775+=("$p");
  elif [ "$m" = 775 ]; then f775+=("$p");
  else f664+=("$p"); fi
done
chmod_batch 2775 "${d2775[@]+"${d2775[@]}"}"
chmod_batch 664 "${f664[@]+"${f664[@]}"}"
chmod_batch 775 "${f775[@]+"${f775[@]}"}"

echo ""
echo "Nachpruefung ..."
"$0" --check --owner "$OWNER" --service-user "$SERVICE_USER" --group "$GROUP" "$ROOT" && exit 0
echo "Es bleiben Abweichungen — Ausgabe oben zeigt, was noch klemmt (z. B. Passwort/sudo abgebrochen)." >&2
exit 1
