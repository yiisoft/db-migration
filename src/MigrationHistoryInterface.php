<?php

declare(strict_types=1);

namespace Yiisoft\Db\Migration;

/**
 * Stores migration history in the database being migrated.
 *
 * Use the migration connection so add() and remove() participate in the current transaction.
 * getHistory() and update() must work even when initialize() has not yet been called.
 */
interface MigrationHistoryInterface
{
    /**
     * Prepare storage before a migration transaction starts. Repeated calls must be safe.
     */
    public function initialize(): void;

    /**
     * Returns the table name or equivalent storage identifier.
     */
    public function getStorageName(): string;

    public function getMigrationNameLimit(): ?int;

    /**
     * Returns application timestamps keyed by migration class, newest first.
     * Preserve reverse application order for equal timestamps. A null or non-positive limit returns all entries.
     *
     * @psalm-return array<class-string, int|string>
     */
    public function getHistory(?int $limit = null): array;

    public function add(string $name): void;

    public function remove(string $name): void;

    /**
     * Apply both lists atomically without executing migrations.
     *
     * @param list<string> $add Migration names to record as applied.
     * @param list<string> $remove Migration names to remove from history.
     */
    public function update(array $add, array $remove): void;
}
