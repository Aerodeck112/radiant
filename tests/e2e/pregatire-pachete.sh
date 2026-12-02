#!/bin/sh
# Construiește pachetele pentru traseele 7 și 8: instalarea, actualizarea 1.0.1, pachetele negative și o actualizare 1.0.2 care eșuează.
# Necesită cheia privată de semnare în keys/update-signing.key. Rulează din rădăcina depozitului.
set -e
php tools/build.php
python3 -c "import shutil; [shutil.rmtree(d, ignore_errors=True) for d in ('build/base', 'build/v101')]"
mkdir -p build/base && (cd build/base && unzip -oq ../../releases/radiant-consulting-install-v1.0.0.zip)
php tools/build-update.php --from=build/base --overlay=dev/update-1.0.1 --version=1.0.1
cp -r build/base build/v101 && cp -r dev/update-1.0.1/app/. build/v101/app/
mkdir -p tests/e2e/.packages
php tools/build-update.php --from=build/v101 --overlay=tests/e2e/fixtures/update-fail-1.0.2 --version=1.0.2 --min-version=1.0.1 \
  --changelog=tests/e2e/fixtures/update-fail-1.0.2/changelog.txt --out=tests/e2e/.packages/update-fail-1.0.2.zip
# Pachetele negative pornesc de la 1.0.2, ca să fie mai noi decât versiunea instalată (1.0.1) și să ajungă la verificarea semnăturii.
php tests/e2e/make-bad-updates.php tests/e2e/.packages/update-fail-1.0.2.zip tests/e2e/.packages
