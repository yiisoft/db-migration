<?php

declare(strict_types=1);

namespace Yiisoft\Db\Migration\Tests\Migration;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Migration\DatabaseConfig;
use Yiisoft\Db\Migration\DatabaseRegistry;
use Yiisoft\Db\Migration\Informer\NullMigrationInformer;
use Yiisoft\Db\Migration\MigrationHistoryInterface;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Injector\Injector;

final class DatabaseRegistryTest extends TestCase
{
    public static function numericNames(): array
    {
        return [
            'int' => [0, '0'],
            'numeric string' => ['1', '1'],
        ];
    }

    #[DataProvider('numericNames')]
    public function testRejectsNumericNames(string|int $name, string $expectedName): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Database names must be non-numeric strings, "' . $expectedName . '" given.');
        new DatabaseRegistry(new Injector(), new NullMigrationInformer(), [
            $name => new DatabaseConfig($this->createMock(ConnectionInterface::class)),
        ]);
    }

    public static function blankNames(): array
    {
        return [
            'empty' => [''],
            'whitespace' => [' '],
        ];
    }

    #[DataProvider('blankNames')]
    public function testRejectsBlankNames(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Database names must be non-empty strings.');
        new DatabaseRegistry(new Injector(), new NullMigrationInformer(), [
            $name => new DatabaseConfig($this->createMock(ConnectionInterface::class)),
        ]);
    }

    public function testRejectsInvalidConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Configuration of the "maps" database must be an instance of "' . DatabaseConfig::class
            . '", "array" given.',
        );
        new DatabaseRegistry(new Injector(), new NullMigrationInformer(), ['maps' => []]);
    }

    public function testRejectsDefaultName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'The "default" database is configured by the existing migration settings and can\'t be redefined.',
        );
        new DatabaseRegistry(new Injector(), new NullMigrationInformer(), [
            'default' => new DatabaseConfig($this->createMock(ConnectionInterface::class)),
        ]);
    }

    public function testCannotCreateSetupForDefaultDatabase(): void
    {
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown additional database: default.');
        $registry->createSetup('default');
    }

    public function testCannotCreateSetupForUnknownDatabase(): void
    {
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown additional database: missing.');
        $registry->createSetup('missing');
    }

    public function testNamesInConfigurationOrder(): void
    {
        $config = new DatabaseConfig($this->createMock(ConnectionInterface::class));
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer(), [
            'maps' => $config,
            'analytics' => $config,
        ]);
        self::assertSame(['maps', 'analytics'], $registry->getNames());
    }

    public function testCustomHistoryForNamedDatabase(): void
    {
        $history = $this->createMock(MigrationHistoryInterface::class);
        $history->method('getStorageName')->willReturn('analytics_history');
        $history->method('getMigrationNameLimit')->willReturn(80);
        $history->expects(self::once())->method('getHistory')->with(1)->willReturn([self::class => 123]);
        $history->expects(self::once())->method('update')->with([self::class], []);
        $config = new DatabaseConfig($this->createMock(ConnectionInterface::class), history: $history);
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer(), ['analytics' => $config]);

        $migrator = $registry->createSetup('analytics')->migrator;

        self::assertSame('analytics_history', $migrator->getHistoryTable());
        self::assertSame(80, $migrator->getMigrationNameLimit());
        $migrator->updateHistory([self::class], []);
        self::assertSame([self::class => 123], $migrator->getHistory(1));
    }

    public function testCustomHistoryRecordsAppliedAndRevertedMigrations(): void
    {
        $migration = $this->createMock(RevertibleMigrationInterface::class);
        $history = $this->createMock(MigrationHistoryInterface::class);
        $history->expects(self::exactly(2))->method('initialize');
        $history->expects(self::once())->method('add')->with($migration::class);
        $history->expects(self::once())->method('remove')->with($migration::class);
        $config = new DatabaseConfig($this->createMock(ConnectionInterface::class), history: $history);
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer(), ['analytics' => $config]);
        $migrator = $registry->createSetup('analytics')->migrator;

        $migrator->up($migration);
        $migrator->down($migration);
    }

    public function testCreateSetup(): void
    {
        $config = new DatabaseConfig(
            $this->createMock(ConnectionInterface::class),
            historyTable: '{{%maps_migration}}',
            migrationNameLimit: 100,
        );
        $registry = new DatabaseRegistry(new Injector(), new NullMigrationInformer(), ['maps' => $config]);

        $setup = $registry->createSetup('maps');

        self::assertSame($config, $setup->config);
        self::assertSame(100, $setup->migrator->getMigrationNameLimit());
        self::assertNotSame($setup->migrator, $registry->createSetup('maps')->migrator);
    }
}
