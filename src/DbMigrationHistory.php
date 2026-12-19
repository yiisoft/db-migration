<?php

declare(strict_types=1);

namespace Yiisoft\Db\Migration;

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Migration\Informer\MigrationInformerInterface;
use Yiisoft\Db\Migration\Informer\NullMigrationInformer;
use Yiisoft\Db\Query\Query;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

use const SORT_DESC;

/**
 * Stores the list of applied migrations in a history table in the target database.
 *
 * This is the default history storage for {@see Migrator}. It creates the table on first use
 * and uses the migration connection so history changes share the migration transaction.
 */
final class DbMigrationHistory implements MigrationHistoryInterface
{
    private bool $initialized = false;

    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly MigrationInformerInterface $informer,
        private readonly string $historyTable = Migrator::DEFAULT_HISTORY_TABLE,
        private ?int $migrationNameLimit = Migrator::DEFAULT_MIGRATION_NAME_LIMIT,
    ) {}

    public function getMigrationNameLimit(): ?int
    {
        if ($this->migrationNameLimit !== null) {
            return $this->migrationNameLimit;
        }

        $tableSchema = $this->db->getSchema()->getTableSchema($this->historyTable);

        if ($tableSchema === null) {
            return null;
        }

        $limit = $tableSchema->getColumns()['name']->getSize();

        if ($limit === null) {
            return null;
        }

        return $this->migrationNameLimit = $limit;
    }

    /**
     * @psalm-return array<class-string, int|string>
     */
    public function getHistory(?int $limit = null): array
    {
        $this->initialize();

        $query = (new Query($this->db))
            ->select(['apply_time', 'name'])
            ->from($this->historyTable)
            ->orderBy(['apply_time' => SORT_DESC, 'id' => SORT_DESC])
            ->indexBy('name');

        if ($limit > 0) {
            $query->limit($limit);
        }

        /** @psalm-var array<class-string, int|string> */
        return $query->column();
    }

    public function getStorageName(): string
    {
        return $this->historyTable;
    }

    /**
     * Adds and removes migration records atomically without executing migrations.
     *
     * @param list<string> $add Migration names to record as applied.
     * @param list<string> $remove Migration names to remove from history.
     */
    public function update(array $add, array $remove): void
    {
        // Create the table before starting the transaction: DDL may implicitly commit it.
        $this->initialize();

        $this->db->transaction(function () use ($add, $remove): void {
            foreach ($add as $name) {
                $this->add($name);
            }
            foreach ($remove as $name) {
                $this->remove($name);
            }
        });
    }

    /**
     * Records a migration as applied without executing it.
     */
    public function add(string $name): void
    {
        $this->initialize();

        $this->db->createCommand()->insert(
            $this->historyTable,
            [
                'name' => $name,
                'apply_time' => time(),
            ],
        )->execute();
    }

    /**
     * Removes a migration record without reverting it.
     */
    public function remove(string $name): void
    {
        $this->initialize();

        $command = $this->db->createCommand();
        $command->delete($this->historyTable, [
            'name' => $name,
        ])->execute();
    }

    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        if ($this->db->getSchema()->getTableSchema($this->historyTable, true) === null) {
            $this->createMigrationHistoryTable();
        }

        $this->initialized = true;
    }

    private function createMigrationHistoryTable(): void
    {
        $tableName = $this->db->getQuoter()->getRawTableName($this->historyTable);
        $this->informer->beginCreateHistoryTable('Creating migration history table "' . $tableName . '"...');

        $b = new MigrationBuilder($this->db, new NullMigrationInformer());

        $b->createTable($this->historyTable, [
            'id' => ColumnBuilder::primaryKey(),
            'name' => ColumnBuilder::string($this->migrationNameLimit)->notNull(),
            'apply_time' => ColumnBuilder::integer()->notNull(),
        ]);

        $this->informer->endCreateHistoryTable('Done.');
    }
}
