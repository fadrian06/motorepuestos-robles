<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * @mago-expect lint:cyclomatic-complexity
 * @mago-expect lint:kan-defect
 */
final readonly class DatabaseBackup
{
    private const FORMAT = 'motorepuestos-robles-backup';
    private const VERSION = 1;

    private BackupDatabase $database;

    public function __construct(
        private PDO $connection,
        string $driver,
    ) {
        $this->database = new BackupDatabase($connection, $driver);
    }

    public static function fromEnvironment(): self
    {
        $driver = strtolower((string) ($_ENV['DB_CONNECTION'] ?? 'sqlite'));

        if ($driver === 'sqlite') {
            $database = (string) ($_ENV['DB_DATABASE'] ?? '');

            if ($database === '' || $database === ':memory:') {
                throw new RuntimeException(
                    'No se puede respaldar una base SQLite sin archivo.',
                );
            }

            if (
                preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/]{1,2})/', $database)
                !== 1
            ) {
                $database =
                    dirname(__DIR__, levels: 2)
                    . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $database);
            }

            $connection = new PDO('sqlite:' . $database, options: [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $connection->exec('PRAGMA foreign_keys = ON');

            return new self($connection, $driver);
        }

        if ($driver === 'mysql') {
            $host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
            $port = (string) ($_ENV['DB_PORT'] ?? '3306');
            $database = (string) ($_ENV['DB_DATABASE'] ?? '');

            if ($database === '') {
                throw new RuntimeException(
                    'No se ha configurado la base de datos.',
                );
            }

            $connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                (string) ($_ENV['DB_USERNAME'] ?? 'root'),
                (string) ($_ENV['DB_PASSWORD'] ?? ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );

            return new self($connection, $driver);
        }

        throw new RuntimeException(
            'El motor de base de datos configurado no admite respaldos.',
        );
    }

    public function driver(): string
    {
        return $this->database->driver();
    }

    public function create(): string
    {
        $tables = [];

        if ($this->driver() === 'mysql') {
            $this->connection->exec(
                'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ',
            );
        }

        $this->connection->beginTransaction();

        try {
            foreach ($this->database->tableNames() as $table) {
                $statement = $this->database->query(
                    'SELECT * FROM ' . $this->database->quoteIdentifier($table),
                );
                /** @var list<array<string, mixed>> $rows */
                $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
                $tables[$table] = $rows;
            }

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }

        return json_encode([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'driver' => $this->driver(),
            'created_at' => date(DATE_ATOM),
            'tables' => (object) $tables,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    public function restore(string $contents): void
    {
        $snapshot = $this->validateSnapshot($contents);

        $this->restoreTables($snapshot['tables'], $snapshot['columns']);
    }

    /**
     * @return array{
     *     tables: array<string, list<array<string, mixed>>>,
     *     columns: array<string, list<string>>
     * }
     */
    private function validateSnapshot(string $contents): array
    {
        try {
            $backup = json_decode(
                $contents,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            );
        } catch (\JsonException $exception) {
            throw new BackupException(
                'El archivo seleccionado no es un respaldo JSON válido.',
                previous: $exception,
            );
        }

        if (
            !is_array($backup)
            || ($backup['format'] ?? null) !== self::FORMAT
            || ($backup['version'] ?? null) !== self::VERSION
            || ($backup['driver'] ?? null) !== $this->driver()
            || !is_array($backup['tables'] ?? null)
        ) {
            throw new BackupException(
                'El archivo no es compatible con esta base de datos.',
            );
        }

        $currentTables = $this->database->tableNames();
        $backupTables = array_keys($backup['tables']);
        sort($currentTables);
        sort($backupTables);

        if ($currentTables !== $backupTables) {
            throw new BackupException(
                'El respaldo no corresponde al esquema actual del sistema.',
            );
        }

        /** @var array<string, list<string>> $columnsByTable */
        $columnsByTable = [];
        /** @var array<string, list<array<string, mixed>>> $validatedTables */
        $validatedTables = [];

        foreach ($currentTables as $table) {
            $columns = $this->database->columnNames($table);
            $rows = $backup['tables'][$table] ?? null;

            if (!is_array($rows) || !array_is_list($rows)) {
                throw new BackupException(
                    'El respaldo contiene datos de tabla inválidos.',
                );
            }

            /** @var list<array<string, mixed>> $validatedRows */
            $validatedRows = [];

            foreach ($rows as $row) {
                if (
                    !is_array($row)
                    || array_diff(array_keys($row), $columns) !== []
                    || array_diff($columns, array_keys($row)) !== []
                ) {
                    throw new BackupException(
                        'El respaldo no coincide con las columnas actuales.',
                    );
                }

                foreach ($row as $value) {
                    if (
                        !is_null($value)
                        && !is_string($value)
                        && !is_int($value)
                        && !is_float($value)
                        && !is_bool($value)
                    ) {
                        throw new BackupException(
                            'El respaldo contiene valores inválidos.',
                        );
                    }
                }

                /** @var array<string, mixed> $row */
                $validatedRows[] = $row;
            }

            $columnsByTable[$table] = array_values($columns);
            $validatedTables[$table] = $validatedRows;
        }

        return [
            'tables' => $validatedTables,
            'columns' => $columnsByTable,
        ];
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tables
     * @param array<string, list<string>> $columnsByTable
     */
    private function restoreTables(array $tables, array $columnsByTable): void
    {
        $currentTables = array_keys($tables);
        $this->database->disableForeignKeyChecks();

        try {
            $this->connection->beginTransaction();

            $this->database->deleteTables($currentTables);
            $this->database->insertTables($tables, $columnsByTable);
            $this->database->assertValidRelationships();
            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            if ($exception instanceof PDOException) {
                throw new BackupException(
                    'No se pudo restaurar el respaldo; los cambios fueron revertidos.',
                    previous: $exception,
                );
            }

            throw $exception;
        } finally {
            $this->database->enableForeignKeyChecks();
        }
    }
}
