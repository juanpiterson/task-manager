#!/bin/sh
set -eu

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --no-progress
fi

php bin/console assets:install public --symlink --relative --no-interaction

exec "$@"
