#!/bin/sh
# Rulează toate traseele E2E în ordine și afișează rezumatul fiecăruia.
# Cerințe: site-ul de test pe :8080 (BASE/DB/SITE_ROOT, vezi lib.js) și găzduirea de tip cPanel pe :8081 pentru traseele 7, 8, 12 și 13.
# Traseele 7, 8, 12 și 13 au nevoie de pachete: sh tests/e2e/pregatire-pachete.sh (din rădăcina depozitului).
cd "$(dirname "$0")"
fail=0
run() {
  out=$(env "$@" 2>&1); code=$?
  echo "$out" | grep -E "^(OK|EȘUAT) " || { echo "EȘUAT $* (nu s-a terminat)"; echo "$out" | tail -5; }
  [ $code -ne 0 ] && fail=1
  echo "$out" | grep "✗" | head -5
}
for t in 01-mobil-radar 02-cazuri-financiare 03-raport-fara-marketing 04-abonare-campanie-dezabonare 05-oferta-crm \
         06-editor-permisiuni 07-instalare-actualizare 08-actualizare-invalida 09-vizual 10-bilingv 11-mentenanta 14-business-lab; do
  run node "$t.js"
done
# Actualizarea la versiunea curentă peste fiecare variantă livrată: 1.0.0 cu prima pagină v2 / dinainte de ea, cu sau fără 1.0.1, și 1.1.0
run BASE_ZIP=.packages/install-1.0.0-86203be.zip node 12-actualizare.js
run BASE_ZIP=.packages/install-1.0.0-86203be.zip WITH_101=1 node 12-actualizare.js
run BASE_ZIP=.packages/install-1.0.0-03a503c.zip PRE_V2=1 node 12-actualizare.js
run BASE_ZIP=.packages/install-1.0.0-03a503c.zip PRE_V2=1 WITH_101=1 node 12-actualizare.js
run BASE_ZIP=.packages/install-1.1.0.zip node 12-actualizare.js
run node 13-instalare.js
exit $fail
