# Yii DB Migration Change Log

## 2.2.2 under development

- no changes in this release.

## 2.2.1 December 26, 2026

- Chg #379: Replace Psalm with PHPStan (@vjik)
- Enh #380: Add PHP 8.6 support (@vjik)

## 2.2.0 October 18, 2026

- New #360, #366, #371: Add support for additional named databases with separate migration history and `--db`
  option to select database (@samdark, @vjik)
- New #363, #373: Add `migrate:mark` to move migration history to a version without executing migrations (@samdark,
  @vjik)
- New #367: Add configurable transaction mode and `--transactional` / `--no-transactional` options for migration
  generation (@samdark)
- Enh #255: Show friendly error on run `./vendor/bin/yii-db-migration` without configuration file (@KalimeroMK)

## 2.1.1 August 10, 2026

- Enh #353: Add info about affected rows to `MigrationBuilder` class methods (@Tigrov)
- Enh #353: Improve private methods visibility in `MigrationBuilder` class (@Tigrov)
- Bug #354: Fix non-namespaced migrations from `sourcePaths` not being found when the path isn't covered by the
  Composer PSR-4 map (@vjik)

## 2.1.0 August 03, 2026

- New #332: Add `MigrationBuilder::insertBatch()` method, deprecate `batchInsert()` (@vjik)
- Enh #317: Explicitly import classes, functions, and constants in "use" section (@mspirkov)
- Enh #318: Remove unnecessary files from Composer package (@mspirkov)
- Enh #319: Remove confirmation prompt from `migrate:create` command as creating a migration is non-destructive (@samdark)
- Enh #319: Improve styling of confirmations (@samdark)
- Enh #322, #330: Improve output of `migrate:up`, `migrate:down`, `migrate:redo`, `migrate:new`, `migrate:history`, and
  `migrate:create` commands: remove redundant messages, replace `>>>` with cleaner output, and move "Database
  connection" info to the top (@samdark, @vjik)
- Enh #333: Use `newMigrationPath` and `newMigrationNamespace` as source (@Tigrov)
- Bug #341: Fix migration namespaces and paths (@Tigrov)
- Bug #350: Fix `getNamespacePath()` matching a sibling namespace as a parent (@rasuvaeff)

## 2.0.1 December 20, 2025

- Enh #312: Add Symfony Console 8 support (@vjik)
- Bug #312: Prevent deprecation notice when using `CreateService::getTemplate()` with `null` (@vjik)

## 2.0.0 December 09, 2025

- New #295: Add `--force-yes` (`-y`) option to `migrate:create`, `migrate:up`, `migrate:down` and `migrate:redo`
  commands to skip confirmation prompts (@vjik)
- Chg #279: Use `ColumnBuilder` class to create table column definitions (@Tigrov)
- Chg #287, #308: Change supported PHP versions to `8.1 - 8.5` (@Tigrov, @vjik)
- Chg #290: Remove `ext-filter` from `require` section of `composer.json` (@Tigrov)
- Chg #300: Replace deprecated `self::getDefaultName()` with `$this->getName()` (@Tigrov)
- Chg #311: Remove `AbstractMigrationBuilder` (@vjik)
- Enh #274, #297: Refactor for compatibility with `yiisoft/db` package (@Tigrov)
- Enh #282, #283, #293: Adapt to Yii DB changes (@Tigrov)
- Enh #287: Minor refactoring (@Tigrov)
- Enh #289: Revert transactional migration when adding migration to history fails (@Tigrov)
- Enh #292: Improve base migration template (@vjik)
- Enh #299: Update `MigrationBuilder::update()` method to adapt changes in `yiisoft/db` (@rustamwin)
- Enh #301: Add `MigrationBuilder::columnBuilder()` method (@Tigrov)
- Enh #311: Explicitly mark readonly properties (@vjik)
- Bug #277: Fix when there is a namespace but the directory does not exist (@Tigrov)
- Bug #286: Explicitly mark nullable parameters (@vjik)

## 1.2.0 November 27, 2024

- Enh #268: Don't use Yii DB deprecated methods in `Migrator` (@BaBL86, @vjik)
- Enh #272: Raise minimum PHP version to `^8.1` with minor refactoring (@Tigrov)

## 1.1.0 December 24, 2023

- New #250: Add shortcuts for UUID columns (@viktorprogger)

## 1.0.0 December 21, 2023

- Initial release.
