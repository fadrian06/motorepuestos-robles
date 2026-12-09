<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOStatement;
use RuntimeException;

/** @mago-expect lint:kan-defect */
final readonly class BackupDatabase
{
    public function __construct(
        private PDO $connection,
        private string $driver,
    ) {}

    public function driver(): string
    {
        return $this->driver;
    }

    /** @return list<string> */
    public function tableNames(): array
    {
        if ($this->driver === 'sqlite') {
            $statement = $this->query(
                'SELECT name FROM sqlite_master '
                . "WHERE type = 'table' AND name NOT LIKE 'sqlite_%' "
                . 'ORDER BY name',
            );
        } else {
            $statement = $this->query('SHOW TABLES');
        }

        $tables = [];

        while (($table = $statement->fetchColumn()) !== false) {
            $tables[] = (string) $table;
        }

        return $tables;
    }

    /** @return list<string> */
    public function columnNames(string $table): array
    {
        if ($this->driver === 'sqlite') {
            $statement = $this->query(
                'PRAGMA table_info(' . $this->quoteIdentifier($table) . ')',
            );
            /** @var list<array{name: string}> $columns */
            $columns = $statement->fetchAll(PDO::FETCH_ASSOC);

            return array_values(array_map(
                static fn(array $column): string => $column['name'],
                $columns,
            ));
        }

        $statement = $this->query(
            'SHOW COLUMNS FROM ' . $this->quoteIdentifier($table),
        );
        /** @var list<array{Field: string}> $columns */
        $columns = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_map(
            static fn(array $column): string => $column['Field'],
            $columns,
        ));
    }

    public function query(string $query): PDOStatement
    {
        $statement = $this->connection->query($query);

        if ($statement === false) {
            throw new RuntimeException(
                'No se pudo consultar la base de datos.',
            );
        }

        return $statement;
    }

    public function quoteIdentifier(string $identifier): string
    {
        $quote = $this->driver === 'mysql' ? '`' : '"';

        return (
            $quote . str_replace($quote, $quote . $quote, $identifier) . $quote
        );
    }

    public function disableForeignKeyChecks(): void
    {
        if ($this->driver === 'sqlite') {
            $this->connection->exec('PRAGMA foreign_keys = OFF');

            return;
        }

        $this->connection->exec('SET FOREIGN_KEY_CHECKS = 0');
    }

    public function enableForeignKeyChecks(): void
    {
        if ($this->driver === 'sqlite') {
            $this->connection->exec('PRAGMA foreign_keys = ON');

            return;
        }

        $this->connection->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** @param list<string> $tables */
    public function deleteTables(array $tables): void
    {
        foreach ($tables as $table) {
            $this->connection->exec(
                'DELETE FROM ' . $this->quoteIdentifier($table),
            );
        }
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tables
     * @param array<string, list<string>> $columnsByTable
     */
    public function insertTables(array $tables, array $columnsByTable): void
    {
        foreach ($tables as $table => $rows) {
            $columns = $columnsByTable[$table];

            if ($columns === []) {
                continue;
            }

            $quotedColumns = array_map($this->quoteIdentifier(...), $columns);
            $placeholders = implode(', ', array_fill(
                start_index: 0,
                count: count($columns),
                value: '?',
            ));
            $insert = $this->connection->prepare(
                'INSERT INTO '
                . $this->quoteIdentifier($table)
                . ' ('
                . implode(', ', $quotedColumns)
                . ') VALUES ('
                . $placeholders
                . ')',
            );

            if ($insert === false) {
                throw new RuntimeException(
                    'No se pudo preparar la restauración de la tabla.',
                );
            }

            foreach ($rows as $row) {
                $insert->execute(array_map(
                    static fn(string $column): mixed => $row[$column],
                    $columns,
                ));
            }
        }
    }

    public function assertValidRelationships(): void
    {
        if ($this->driver !== 'sqlite') {
            return;
        }

        $violations = $this->query('PRAGMA foreign_key_check')->fetchAll();

        if ($violations !== []) {
            throw new BackupException(
                'El respaldo contiene relaciones de datos inválidas.',
            );
        }
    }
}
