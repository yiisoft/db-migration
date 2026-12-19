<?php

declare(strict_types=1);

namespace Yiisoft\Db\Migration;

use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Migration\Informer\MigrationInformerInterface;

/**
 * Applies and reverts migrations and records successful changes through {@see MigrationHistoryInterface}.
 *
 * For transactional migrations, it runs the migration and updates its history in the same transaction.
 */
final class Migrator
{
    /**
     * Default name of the migration history table.
     */
    public const DEFAULT_HISTORY_TABLE = '{{%migration}}';

    /**
     * Default maximum length of a migration name.
     */
    public const DEFAULT_MIGRATION_NAME_LIMIT = 180;

    private readonly MigrationHistoryInterface $history;

    /**
     * @param MigrationHistoryInterface|null $history Custom history for $db. When supplied, it determines
     * the storage name and migration name limit.
     */
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly MigrationInformerInterface $informer,
        string $historyTable = self::DEFAULT_HISTORY_TABLE,
        ?int $migrationNameLimit = self::DEFAULT_MIGRATION_NAME_LIMIT,
        private readonly ?int $maxSqlOutputLength = null,
        ?MigrationHistoryInterface $history = null,
    ) {
        $this->history = $history ?? new DbMigrationHistory($db, $informer, $historyTable, $migrationNameLimit);
    }

    public function setIo(?SymfonyStyle $io): void
    {
        $this->informer->setIo($io);
    }

    public function up(MigrationInterface $migration): void
    {
        $this->history->initialize();

        match ($migration instanceof TransactionalMigrationInterface) {
            true => $this->db->transaction(fn() => $this->migrateUp($migration)),
            false => $this->migrateUp($migration),
        };
    }

    public function down(RevertibleMigrationInterface $migration): void
    {
        $this->history->initialize();

        match ($migration instanceof TransactionalMigrationInterface) {
            true => $this->db->transaction(fn() => $this->migrateDown($migration)),
            false => $this->migrateDown($migration),
        };
    }

    public function getMigrationNameLimit(): ?int
    {
        return $this->history->getMigrationNameLimit();
    }

    /**
     * @psalm-return array<class-string, int|string>
     */
    public function getHistory(?int $limit = null): array
    {
        return $this->history->getHistory($limit);
    }

    public function getHistoryTable(): string
    {
        return $this->history->getStorageName();
    }

    /**
     * Adds and removes migration records atomically without executing migrations.
     *
     * @param list<string> $add Migration names to record as applied.
     * @param list<string> $remove Migration names to remove from history.
     */
    public function updateHistory(array $add, array $remove): void
    {
        $this->history->update($add, $remove);
    }

    private function createBuilder(): MigrationBuilder
    {
        return new MigrationBuilder($this->db, $this->informer, $this->maxSqlOutputLength);
    }

    private function migrateUp(MigrationInterface $migration): void
    {
        $migration->up($this->createBuilder());
        $this->history->add($migration::class);
    }

    private function migrateDown(RevertibleMigrationInterface $migration): void
    {
        $migration->down($this->createBuilder());
        $this->history->remove($migration::class);
    }
}
