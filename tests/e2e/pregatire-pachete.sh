#!/bin/sh
# Construiește pachetele pentru traseele 7, 8, 12 și 13. Necesită cheia privată de semnare în keys/update-signing.key.
# Rulează din rădăcina depozitului. Arhivele de livrat ajung în releases/, pachetele de test în tests/e2e/.packages/.
#
#  - releases/radiant-consulting-install-v<versiune>.zip   instalarea versiunii curente (tools/build.php)
#  - releases/radiant-consulting-update-v<versiune>.zip    actualizarea semnată la versiunea curentă (de la 1.0.0, 1.0.1, 1.1.0)
#  - .packages/install-1.0.0-<commit>.zip                  versiunile 1.0.0 livrate, refăcute din git:
#        03a503c = înainte de prima pagină v2, 86203be = cu prima pagină v2
#  - .packages/install-1.1.0.zip                          arhiva de instalare 1.1.0 livrată (din releases/)
#  - .packages/update-1.0.1.zip                            actualizarea de test 1.0.1 (peste 86203be)
#  - .packages/update-fail-1.0.2.zip + pachetele negative  pentru traseul 8
set -e
P=tests/e2e/.packages
mkdir -p "$P" build
clean() { python3 -c "import shutil, sys; [shutil.rmtree(d, ignore_errors=True) for d in sys.argv[1:]]" "$@"; }

php tools/build.php
# Actualizarea pornește de la cea mai veche versiune 1.0.0 livrată (03a503c), ca să cuprindă toate fișierele
# schimbate de atunci; se aplică la fel peste orice 1.0.0, 1.0.1 sau 1.1.0 (fișierele identice se rescriu fără efect).
V=$(cat VERSION)
php tools/build-update.php --from=03a503c --version="$V" --min-version=1.0.0 --changelog="tools/changelogs/$V.txt"
cp releases/radiant-consulting-install-v1.1.0.zip "$P/install-1.1.0.zip"

for c in 03a503c 86203be; do
  git worktree remove --force "build/wt-$c" 2>/dev/null || true
  clean "build/wt-$c"
  git worktree add --detach "build/wt-$c" "$c" >/dev/null
  (cd "build/wt-$c" && php tools/build.php >/dev/null)
  cp "build/wt-$c/releases/radiant-consulting-install-v1.0.0.zip" "$P/install-1.0.0-$c.zip"
  git worktree remove --force "build/wt-$c"
done

clean build/base build/v101
mkdir -p build/base && (cd build/base && unzip -oq "../../$P/install-1.0.0-86203be.zip")
php tools/build-update.php --from=build/base --to=build/base --overlay=tests/e2e/fixtures/update-1.0.1 --version=1.0.1 --out="$P/update-1.0.1.zip"
cp -r build/base build/v101 && cp -r tests/e2e/fixtures/update-1.0.1/app/. build/v101/app/
# Ținta este 1.0.0 + overlay: pachetul șterge release-notes.php (al lui 1.0.1), ca traseul 8 să verifice că revenirea îl pune la loc.
php tools/build-update.php --from=build/v101 --to=build/base --overlay=tests/e2e/fixtures/update-fail-1.0.2 --version=1.0.2 --min-version=1.0.1 \
  --changelog=tests/e2e/fixtures/update-fail-1.0.2/changelog.txt --out="$P/update-fail-1.0.2.zip"
# Pachetele negative pornesc de la 1.0.2, ca să fie mai noi decât versiunea instalată (1.0.1) și să ajungă la verificarea semnăturii.
php tests/e2e/make-bad-updates.php "$P/update-fail-1.0.2.zip" "$P"
