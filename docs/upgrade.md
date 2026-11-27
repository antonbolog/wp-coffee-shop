# Upgrade an existing store

This guide moves an installed store to the WordPress, PHP, and WooCommerce versions pinned in `compose.yaml` and `Makefile`.
Use it for every update once those pins have changed.
A fresh clone needs only `make setup` from [Store setup](store-setup.md).

## Why make setup is not enough

The WordPress image copies WordPress core into `./wordpress` only when the directory is empty.
With new image tags, `make up` recreates the containers on the new PHP runtime, but WordPress core and WooCommerce in `./wordpress` keep their installed versions.
`make setup` leaves both alone, because WordPress is already installed and WooCommerce is already present.
Update them with the WP-CLI commands below rather than **Dashboard > Updates**, which installs the latest release instead of the pinned one.

## Check for updates

This check is read-only.
It changes no files, pins, containers, or store data, and the proposed versions go into a separate change to `compose.yaml`, `Makefile`, `README.md`, and [Store setup](store-setup.md).
Give a coding agent this prompt:

> Read docs/upgrade.md and check official releases for updates to our pinned WordPress and WooCommerce versions. Report the proposed versions, PHP compatibility, relevant checkout or database changes, and which checks to run for this release.

The official sources are:

- WordPress releases: [WordPress News releases](https://wordpress.org/news/category/releases/).
- WordPress image tags, including the `-php<version>-apache` and `cli-<version>-php<version>` variants: [Docker Hub `wordpress` tags](https://hub.docker.com/_/wordpress/tags).
- PHP support: [PHP compatibility and WordPress versions](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).
- WooCommerce releases and their PHP requirements: [WooCommerce on WordPress.org](https://wordpress.org/plugins/woocommerce/) and [WooCommerce GitHub releases](https://github.com/woocommerce/woocommerce/releases).

## How to run the commands

Run every block from the repository root, in one terminal, in the order of this guide.
Each block uses variables set by an earlier block.
A block stops at the first failed command, and a block that needs a missing variable stops with an error that names the section to run first.
If you open a new terminal, set `BACKUP`, `COPY_PROJECT`, `COPY_DIR`, `COMPOSE_PROJECT_NAME`, and `WORDPRESS_DIR` again, and run [Read the target versions](#read-the-target-versions) again.

## Read the target versions

Check out the commit with the new pins, without running `make up` yet.
Read the targets from the pins:

```sh
WP_IMAGE=$(sed -nE 's/^ +image: (wordpress:[^ ]+-apache)$/\1/p' compose.yaml | head -n 1)
WP_VERSION=$(printf '%s\n' "$WP_IMAGE" | sed -nE 's/^wordpress:([0-9]+\.[0-9]+(\.[0-9]+)?)-php[0-9]+\.[0-9]+-apache$/\1/p')
PHP_VERSION=$(printf '%s\n' "$WP_IMAGE" | sed -nE 's/^wordpress:[0-9.]+-php([0-9]+\.[0-9]+)-apache$/\1/p')
WC_VERSION=$(sed -nE 's/^.*wp plugin install woocommerce --version=([0-9]+\.[0-9]+(\.[0-9]+)?)( .*)?$/\1/p' Makefile)
if [ -n "$WP_VERSION" ] && [ -n "$PHP_VERSION" ] && [ -n "$WC_VERSION" ] \
  && [ "$(sed 's/^ *//' compose.yaml | grep -cxF "image: $WP_IMAGE")" -eq 2 ] \
  && [ "$(sed 's/^ *//' compose.yaml | grep -cxE "image: wordpress:cli-[0-9.]+-php$PHP_VERSION")" -eq 2 ]; then
  echo "Targets: $WP_IMAGE, WordPress $WP_VERSION, PHP $PHP_VERSION, WooCommerce $WC_VERSION"
else
  echo "Error: compose.yaml and Makefile do not pin valid WP_IMAGE, WP_VERSION, PHP_VERSION, and WC_VERSION values. Fix the pins and run this block again." >&2
  unset WP_IMAGE WP_VERSION PHP_VERSION WC_VERSION
fi
```

| Variable | Source | Valid value | Example |
| --- | --- | --- | --- |
| `WP_IMAGE` | The first `wordpress:<version>-php<version>-apache` image in `compose.yaml`, used by the `wordpress` and `warehouse` services. | Exactly two services use it. | `wordpress:7.1.5-php8.4-apache` |
| `WP_VERSION` | The WordPress part of `WP_IMAGE`. | `X.Y` or `X.Y.Z` | `7.1.5` |
| `PHP_VERSION` | The PHP part of `WP_IMAGE`. | `X.Y`, and the `cli` and `scheduler` services use a `wordpress:cli-<version>-php<PHP_VERSION>` image. | `8.4` |
| `WC_VERSION` | The `--version` of `wp plugin install woocommerce` in the `setup` target of `Makefile`. | `X.Y` or `X.Y.Z` | `11.3.1` |

The block prints `Targets:` with the four values.
On an error it clears all four variables, so the later blocks stop instead of using a missing or partial value.

## Back up the store

Back up the main store, which still runs its current containers.
The block dumps the database, stops the store, and archives the WordPress files:

```sh
export COMPOSE_PROJECT_NAME=wp-coffee-shop WORDPRESS_DIR=./wordpress
STAMP=$(date +%Y%m%d-%H%M%S)
BACKUP=backups/$STAMP
mkdir -p backups && mkdir "$BACKUP" &&
  docker compose exec -T db sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > "$BACKUP/coffee-db.sql" &&
  tail -n 1 "$BACKUP/coffee-db.sql" &&
  make stop &&
  tar -czf "$BACKUP/wordpress-files.tar.gz" -C "$WORDPRESS_DIR" . &&
  echo "Backup: $BACKUP"
```

The last line of the dump starts with `-- Dump completed`.
The backup covers the database and the WordPress files, not the warehouse mock receipts.
Git ignores `backups/`, which holds customer orders, so keep it local.
The main store stays stopped until you upgrade it or [roll it back](#roll-back).

## Rehearse on a copy

The ports and the site URL are fixed, so the copy runs as a separate Compose project while the main store is stopped.
The copy's project name and WordPress directory include the backup timestamp.
Check that neither exists yet:

```sh
COPY_PROJECT=wp-coffee-shop-upgrade-${STAMP:?Run Back up the store first}
COPY_DIR=./wordpress-upgrade-$STAMP
if [ -e "$COPY_DIR" ] \
  || [ -n "$(docker ps -aq --filter "label=com.docker.compose.project=$COPY_PROJECT")" ] \
  || [ -n "$(docker volume ls -q --filter "label=com.docker.compose.project=$COPY_PROJECT")" ] \
  || docker volume inspect "${COPY_PROJECT}_database" >/dev/null 2>&1 \
  || docker volume inspect "${COPY_PROJECT}_warehouse" >/dev/null 2>&1; then
  echo "Error: $COPY_PROJECT or $COPY_DIR already exists. Take a new backup to get a new timestamp." >&2
  unset COPY_PROJECT COPY_DIR
else
  echo "Copy: $COPY_PROJECT in $COPY_DIR"
fi
```

Restore the backup into the copy, with the copy's warehouse receipts copied from the main store:

```sh
export COMPOSE_PROJECT_NAME="${COPY_PROJECT:?Run the copy check first}" WORDPRESS_DIR="${COPY_DIR:?Run the copy check first}" &&
  mkdir "$WORDPRESS_DIR" &&
  tar -xzf "$BACKUP/wordpress-files.tar.gz" -C "$WORDPRESS_DIR" &&
  docker compose create &&
  docker run --rm -v wp-coffee-shop_warehouse:/from:ro -v "${COMPOSE_PROJECT_NAME}_warehouse:/to" "${WP_IMAGE:?Run Read the target versions first}" cp -a /from/. /to/ &&
  docker compose up -d --wait db &&
  docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "$BACKUP/coffee-db.sql" &&
  echo "Restored $BACKUP into $COMPOSE_PROJECT_NAME"
```

Run [Upgrade the store](#upgrade-the-store) for the copy.
When the copy passes, stop it and select the main store:

```sh
docker compose -p "${COPY_PROJECT:?}" stop &&
  export COMPOSE_PROJECT_NAME=wp-coffee-shop WORDPRESS_DIR=./wordpress
```

Then run [Upgrade the store](#upgrade-the-store) again for the main store.
If the copy fails, [roll back](#roll-back) the copy or leave it stopped, and restart the main store unchanged with `docker compose -p wp-coffee-shop start`.

## Upgrade the store

`COMPOSE_PROJECT_NAME` and `WORDPRESS_DIR` select the store: the copy during the rehearsal, then `wp-coffee-shop` and `./wordpress`.

1. Recreate the containers on the pinned images.
   `make setup` reports that WordPress and WooCommerce are already installed and changes neither.

   ```sh
   echo "Upgrading ${COMPOSE_PROJECT_NAME:?Select the store first} in ${WORDPRESS_DIR:?Select the store first}" && make setup
   ```

2. Apply the pinned core and plugin updates:

   ```sh
   docker compose run --rm cli wp core update --version="${WP_VERSION:?Run Read the target versions first}" &&
     docker compose run --rm cli wp plugin update woocommerce --version="${WC_VERSION:?Run Read the target versions first}"
   ```

3. Run the database updates for WordPress and WooCommerce:

   ```sh
   docker compose run --rm cli wp core update-db && docker compose run --rm cli wp wc update
   ```

   Either command can report that the database is already up to date.

4. Verify the installed versions:

   | Command | Expected output |
   | --- | --- |
   | `docker compose run --rm cli wp core version` | `$WP_VERSION` |
   | `docker compose run --rm cli wp plugin get woocommerce --field=version` | `$WC_VERSION` |
   | `docker compose run --rm cli wp option get woocommerce_db_version` | `$WC_VERSION` |
   | `docker compose run --rm cli wp plugin list --status=active --field=name` | `woocommerce` and the three plugins in [Plugins](plugins.md) |
   | `docker compose exec wordpress php -r 'echo PHP_VERSION, PHP_EOL;'` | `$PHP_VERSION` followed by a patch number |

5. Run the checkout smoke test with order placement disabled:

   ```sh
   E2E_PLACE_ORDER=0 npm run test:e2e
   ```

   The three cart tests pass and the order test is skipped, so no order is placed.
   [Playwright checkout tests](playwright-tests.md) has the install steps and the full order test.

## Roll back

Roll back the store that failed, the copy or the main store, from the same backup.
First check out the commit with the previous pins.
Then set `COMPOSE_PROJECT_NAME` and `WORDPRESS_DIR` to the store that was upgraded: `$COPY_PROJECT` and `$COPY_DIR` for the copy, or `wp-coffee-shop` and `./wordpress` for the main store.

```sh
echo "Rolling back $COMPOSE_PROJECT_NAME in $WORDPRESS_DIR from $BACKUP" &&
  test -f "${BACKUP:?Set BACKUP to the backup directory}/coffee-db.sql" &&
  test -f "$BACKUP/wordpress-files.tar.gz" &&
  docker compose -p "${COMPOSE_PROJECT_NAME:?Set the store to roll back}" stop &&
  mv "${WORDPRESS_DIR:?Set the store to roll back}" "$WORDPRESS_DIR-failed-$(date +%Y%m%d-%H%M%S)" &&
  mkdir "$WORDPRESS_DIR" &&
  tar -xzf "$BACKUP/wordpress-files.tar.gz" -C "$WORDPRESS_DIR" &&
  docker compose up -d --wait db &&
  docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "$BACKUP/coffee-db.sql" &&
  make up
```

The files and the database are restored while only MariaDB runs, and the full store starts only after the import succeeds.
If the import fails, only MariaDB keeps running; fix the cause, then run the `docker compose exec` import and `make up` again.
The dump drops and recreates each table, so the import replaces the upgraded database.
The upgraded WordPress files stay in the `-failed-` directory next to the restored one, and Git ignores both.

The rollback does not restore the local warehouse mock.
It keeps the receipts for orders placed after the backup, although those orders are gone from the restored database.
The export key combines the store ID and the order ID, so a new order that reuses one of those order IDs gets the old receipt back if its items match, or a `409` conflict if they differ.
