<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use App\Services\BackupException;
use App\Services\DatabaseBackup;
use Leaf\Flash;
use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class RestoreBackup implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private DatabaseBackup $databaseBackup,
        private Flash $flash,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $files = $request->getUploadedFiles();
        $file = $files['backup'] ?? null;

        if (
            !$file instanceof UploadedFileInterface
            || $file->getError() !== UPLOAD_ERR_OK
        ) {
            $this->flash->set([
                'Selecciona un archivo de respaldo válido para restaurar.',
            ]);

            return $this->redirect();
        }

        $stream = $file->getStream();
        $stream->rewind();
        $contents = $stream->getContents();

        if ($contents === '') {
            $this->flash->set(['El archivo de respaldo está vacío.']);

            return $this->redirect();
        }

        try {
            $this->databaseBackup->restore($contents);
        } catch (BackupException $exception) {
            $this->flash->set([$exception->getMessage()]);

            return $this->redirect();
        }

        $this->flash->set(['La base de datos se restauró correctamente.']);

        return $this->redirect();
    }

    private function redirect(): ResponseInterface
    {
        return $this->responseFactory->createResponse()->withHeader(
            'location',
            '/respaldos',
        );
    }
}
