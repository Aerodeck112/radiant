#!/bin/sh
# Rulează cele 11 trasee E2E în ordine și afișează rezumatul fiecăruia.
# Cerințe: site-ul de test pe :8080 (BASE/DB/SITE_ROOT, vezi lib.js) și găzduirea de tip cPanel pe :8081 pentru traseele 7–8.
# Traseele 7–8 au nevoie de pachete: sh tests/e2e/pregatire-pachete.sh (din rădăcina depozitului).
cd "$(dirname "$0")"
fail=0
for t in 01-mobil-radar 02-cazuri-financiare 03-raport-fara-marketing 04-abonare-campanie-dezabonare 05-oferta-crm \
         06-editor-permisiuni 07-instalare-actualizare 08-actualizare-invalida 09-vizual \
         10-bilingv 11-mentenanta; do
  out=$(node "$t.js" 2>&1); code=$?
  echo "$out" | grep -E "^(OK|EȘUAT) " || { echo "EȘUAT $t (nu s-a terminat)"; echo "$out" | tail -5; }
  [ $code -ne 0 ] && fail=1
  echo "$out" | grep "✗" | head -5
done
exit $fail
