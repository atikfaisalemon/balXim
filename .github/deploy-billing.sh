#!/usr/bin/env bash
set -euo pipefail

release_commit=$1
site=/www/wwwroot/billing.signalicon.xyz
php=/www/server/php/84/bin/php
database="$site/database/database.sqlite"
deploy_dir="$site/storage/app/private/deployment"
composer_version=2.11.4
composer_checksum=564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de
composer_binary="$deploy_dir/composer-$composer_version.phar"
node_version=v22.24.0
node_checksum=d97f6cf3dcda8aac8401ffc168b0e6b6debb387a10816752e40e4bc88de33fa2
node_archive="node-$node_version-linux-x64.tar.xz"
node_directory="$deploy_dir/node-$node_version-linux-x64"

cd "$site"
previous_commit=$(git rev-parse HEAD)
if [[ $previous_commit == "$release_commit" ]]; then
    echo 'The verified commit is already deployed.'
    exit 0
fi

test "$(git symbolic-ref --short HEAD)" = main
test -z "$(git status --porcelain --untracked-files=no)"
git merge-base --is-ancestor "$previous_commit" "$release_commit"
test -r .env
test -s "$database"
if git cat-file -e "$release_commit:database/database.sqlite" 2>/dev/null ||
   git cat-file -e "$release_commit:.env" 2>/dev/null; then
    echo 'The release contains a production data file.' >&2
    exit 1
fi

mkdir -p -m 700 "$deploy_dir"
chmod 700 "$deploy_dir"
exec 9>"$deploy_dir/lock"
flock -n 9
test "$(git rev-parse HEAD)" = "$previous_commit"
staging=$(mktemp -d "$deploy_dir/stage-XXXXXXXX")
trap 'rm -rf -- "$staging"' EXIT

if [[ ! -x $node_directory/bin/node ]]; then
    (
        cd "$staging"
        release_url="https://nodejs.org/dist/$node_version"
        curl --proto '=https' -fsS --retry 2 --max-time 90 -O "$release_url/$node_archive"
        printf '%s  %s\n' "$node_checksum" "$node_archive" | sha256sum -c -
        tar -xJf "$node_archive"
        mv "${node_archive%.tar.xz}" "$node_directory"
    )
fi

if [[ ! -s $composer_binary ]]; then
    (
        cd "$staging"
        curl --proto '=https' -fsS --compressed --retry 2 --max-time 45 \
            -o composer.phar "https://getcomposer.org/download/$composer_version/composer.phar"
        printf '%s  composer.phar\n' "$composer_checksum" | sha256sum -c -
        mv composer.phar "$composer_binary"
    )
fi

mkdir "$staging/app"
git archive "$release_commit" | tar -xf - -C "$staging/app"
(
    cd "$staging/app"
    export PATH="$node_directory/bin:$PATH"
    export COMPOSER_HOME="$deploy_dir/composer" npm_config_cache="$deploy_dir/npm"
    "$php" "$composer_binary" install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts
    "$php" artisan package:discover --no-interaction
    npm ci --no-audit --no-fund
    npm run build
    test -s public/build/manifest.json
)

backup_retention=10
backup=$(mktemp -d "$deploy_dir/backup-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXXXX")
old_build=0
old_vendor=0
new_build=0
new_vendor=0
code_changed=0
migration_started=0

clear_bootstrap_manifests() {
    rm -f bootstrap/cache/config.php bootstrap/cache/packages.php bootstrap/cache/services.php
}

prune_old_backups() {
    local -a backups=()
    local dir
    while IFS= read -r dir; do
        backups+=("$dir")
    done < <(ls -1dt -- "$deploy_dir"/backup-* 2>/dev/null || true)

    if (( ${#backups[@]} > backup_retention )); then
        rm -rf -- "${backups[@]:backup_retention}"
    fi
}

rollback() {
    trap - ERR
    trap - EXIT
    echo 'Deployment failed. Restoring the previous release.' >&2
    if (( new_vendor )); then mv vendor "$staging/failed-vendor" || exit 1; fi
    if (( old_vendor )); then mv "$staging/previous-vendor" vendor || exit 1; fi
    if (( new_build )); then mv public/build "$staging/failed-build" || exit 1; fi
    if (( old_build )); then mv "$staging/previous-build" public/build || exit 1; fi
    if (( code_changed )); then git reset --keep "$previous_commit" || exit 1; fi
    if (( migration_started )); then
        sqlite3 "$database" '.timeout 5000' ".restore '$backup/database.sqlite'" || exit 1
    fi
    clear_bootstrap_manifests || exit 1
    "$php" artisan optimize:clear --no-interaction || exit 1
    "$php" artisan up --no-interaction
    exit 1
}

test ! -e storage/framework/down
"$php" artisan down --retry=60 --no-interaction

if ! sqlite3 -readonly "$database" '.timeout 5000' ".backup '$backup/database.sqlite'" ||
   ! chmod 600 "$backup/database.sqlite" ||
   [[ $(sqlite3 -readonly "$backup/database.sqlite" 'PRAGMA quick_check;') != ok ]]; then
    rm -rf -- "$backup"
    "$php" artisan up --no-interaction
    exit 1
fi

trap rollback ERR
git merge --ff-only "$release_commit"
code_changed=1
mv vendor "$staging/previous-vendor"
old_vendor=1
mv "$staging/app/vendor" vendor
new_vendor=1
if [[ -d public/build ]]; then
    mv public/build "$staging/previous-build"
    old_build=1
fi
mv "$staging/app/public/build" public/build
new_build=1

clear_bootstrap_manifests
"$php" artisan optimize:clear --no-interaction
"$php" artisan package:discover --no-interaction
migration_started=1
"$php" artisan migrate --force --no-interaction
"$php" artisan up --no-interaction
trap - ERR
prune_old_backups
echo "Deployed $release_commit"
