<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * @mago-expect lint:cyclomatic-complexity
 * @mago-expect lint:kan-defect
 */
final readonly class BackupStorage
{
    private const LIMIT = 10;
    private const FILE_PERMISSIONS = 0o600;
    private const DIRECTORY_PERMISSIONS = 0o700;
    private const NAME_PATTERN = '/^respaldo-\d{8}-\d{6}-\d{6}-[a-f0-9]{16}\.json$/D';

    public function __construct(
        private string $directory,
        private string $documentRoot,
    ) {}

    public static function fromEnvironment(): self
    {
        $directory = (string) ($_ENV['BACKUP_DIRECTORY'] ?? '');

        if ($directory === '') {
            $directory =
                dirname(__DIR__, levels: 2)
                . DIRECTORY_SEPARATOR
                . 'storage'
                . DIRECTORY_SEPARATOR
                . 'backups';
        }

        return new self($directory, (string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    }

    /** @return list<array{name: string, created_at: int, size: int}> */
    public function list(): array
    {
        $directory = $this->resolveDirectory();
        $files = scandir($directory, SCANDIR_SORT_DESCENDING);

        if ($files === false) {
            throw new RuntimeException('No se pudo consultar los respaldos.');
        }

        $backups = [];

        foreach ($files as $name) {
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $name;

            if (!is_file($path) || is_link($path)) {
                continue;
            }

            $size = filesize($path);
            $createdAt = filemtime($path);

            if ($size === false || $createdAt === false) {
                continue;
            }

            $backups[] = [
                'name' => $name,
                'created_at' => $createdAt,
                'size' => $size,
            ];
        }

        return $backups;
    }

    public function save(string $contents): void
    {
        $directory = $this->resolveDirectory();
        $lock = fopen($directory . DIRECTORY_SEPARATOR . '.lock', mode: 'c');

        if ($lock === false) {
            throw new RuntimeException(
                'No se pudo bloquear el almacenamiento.',
            );
        }

        if (!flock($lock, LOCK_EX)) {
            fclose($lock);

            throw new RuntimeException(
                'No se pudo bloquear el almacenamiento.',
            );
        }

        try {
            $now = microtime(true);
            $name =
                'respaldo-'
                . date('Ymd-His', (int) $now)
                . '-'
                . sprintf('%06d', (int) (($now - floor($now)) * 1_000_000))
                . '-'
                . bin2hex(random_bytes(8))
                . '.json';
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            $temporaryPath =
                $directory
                . DIRECTORY_SEPARATOR
                . '.pending-'
                . bin2hex(random_bytes(16));
            $file = fopen($temporaryPath, mode: 'xb');

            if ($file === false) {
                throw new RuntimeException('No se pudo crear el respaldo.');
            }

            try {
                if (
                    DIRECTORY_SEPARATOR !== '\\'
                    && !chmod($temporaryPath, self::FILE_PERMISSIONS)
                ) {
                    throw new RuntimeException(
                        'No se pudo proteger el archivo de respaldo.',
                    );
                }
                $length = strlen($contents);
                $written = 0;

                while ($written < $length) {
                    $count = fwrite($file, substr($contents, $written));

                    if ($count === false || $count === 0) {
                        throw new RuntimeException(
                            'No se pudo guardar el respaldo completo.',
                        );
                    }

                    $written += $count;
                }

                if (!fflush($file)) {
                    throw new RuntimeException(
                        'No se pudo guardar el respaldo.',
                    );
                }
            } catch (Throwable $exception) {
                fclose($file);
                unlink($temporaryPath);

                throw $exception;
            }

            fclose($file);

            if (!rename($temporaryPath, $path)) {
                unlink($temporaryPath);

                throw new RuntimeException('No se pudo finalizar el respaldo.');
            }

            $otherBackups = array_values(array_filter(
                $this->list(),
                static fn(array $backup): bool => $backup['name'] !== $name,
            ));

            foreach (array_slice($otherBackups, self::LIMIT - 1) as $backup) {
                if (!unlink(
                    $directory . DIRECTORY_SEPARATOR . $backup['name'],
                )) {
                    throw new RuntimeException(
                        'Se creó el respaldo, pero no se pudo aplicar el límite de conservación.',
                    );
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function read(string $name): string
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new BackupException('El respaldo solicitado no existe.');
        }

        $directory = $this->resolveDirectory();
        $lock = fopen($directory . DIRECTORY_SEPARATOR . '.lock', mode: 'c');

        if ($lock === false) {
            throw new RuntimeException(
                'No se pudo bloquear el almacenamiento.',
            );
        }

        if (!flock($lock, LOCK_SH)) {
            fclose($lock);

            throw new RuntimeException(
                'No se pudo bloquear el almacenamiento.',
            );
        }

        try {
            $path = $directory . DIRECTORY_SEPARATOR . $name;

            if (!is_file($path) || is_link($path)) {
                throw new BackupException('El respaldo solicitado no existe.');
            }

            $contents = file_get_contents($path);

            if ($contents === false) {
                throw new RuntimeException('No se pudo leer el respaldo.');
            }

            return $contents;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function resolveDirectory(): string
    {
        $parent = realpath(dirname($this->directory));
        $name = basename($this->directory);

        if ($parent === false || $name === '.' || $name === '..') {
            throw new RuntimeException(
                'Configura BACKUP_DIRECTORY con una ruta válida fuera del directorio público.',
            );
        }

        $directory = $parent . DIRECTORY_SEPARATOR . $name;
        $this->ensurePrivatePath($directory);

        if (
            !is_dir($directory)
            && !mkdir($directory, self::DIRECTORY_PERMISSIONS)
        ) {
            throw new RuntimeException(
                'No se pudo crear el directorio de respaldos.',
            );
        }

        $resolved = realpath($directory);

        if ($resolved === false) {
            throw new RuntimeException(
                'No se pudo acceder al directorio de respaldos.',
            );
        }

        $this->ensurePrivatePath($resolved);

        return $resolved;
    }

    private function ensurePrivatePath(string $directory): void
    {
        $projectRoot = realpath(dirname(__DIR__, levels: 2));
        $storage = $projectRoot . DIRECTORY_SEPARATOR . 'storage';
        $defaultDirectory = $storage . DIRECTORY_SEPARATOR . 'backups';
        $path = rtrim($directory, DIRECTORY_SEPARATOR);
        $defaultPath = rtrim($defaultDirectory, DIRECTORY_SEPARATOR);

        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $defaultPath = strtolower($defaultPath);
        }

        if ($path === $defaultPath) {
            if (is_link($storage) || is_link($defaultDirectory)) {
                throw new RuntimeException(
                    'El directorio de respaldos no puede ser un enlace simbólico.',
                );
            }

            return;
        }

        foreach ([dirname(__DIR__, levels: 2), $this->documentRoot] as $root) {
            $resolvedRoot = $root === '' ? false : realpath($root);

            if ($resolvedRoot === false) {
                continue;
            }

            $rootPath = rtrim($resolvedRoot, DIRECTORY_SEPARATOR);
            $path = rtrim($directory, DIRECTORY_SEPARATOR);

            if (DIRECTORY_SEPARATOR === '\\') {
                $rootPath = strtolower($rootPath);
                $path = strtolower($path);
            }

            if (
                $path === $rootPath
                || str_starts_with($path, $rootPath . DIRECTORY_SEPARATOR)
            ) {
                throw new RuntimeException(
                    'El directorio de respaldos debe estar fuera del directorio público.',
                );
            }
        }
    }
}
