#!/bin/sh
# Script lancé par le service "init", une seule fois, avant le serveur PHP.
# "set -e" : on s'arrête à la première erreur ; init finit alors en échec, ce
# qui empêche PHP et Nginx de démarrer sur un projet mal préparé.
set -e

cd /var/www/html

echo "==> Chargement automatique des classes"
composer dump-autoload --no-interaction

echo "==> Compilation des styles"
sass --no-source-map game/front/styles/main.scss public/build/app.css

# Seules les migrations pas encore appliquées sont jouées : les parties en
# cours sont gardées d'un lancement à l'autre.
echo "==> Migrations de la base"
php game/api/bin/migrate.php

echo "==> Initialisation terminée"
