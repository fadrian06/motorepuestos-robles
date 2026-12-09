<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use App\Services\BackupException;
use App\Services\BackupStorage;
use App\Services\DatabaseBackup;
use Leaf\Flash;
use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final readonly class RestoreSavedBackup implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private BackupStorage $storage,
        private DatabaseBackup $databaseBackup,
        private Flash $flash,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $contents = $this->storage->read((string) $request->getAttribute(
                'name',
            ));
            $this->databaseBackup->restore($contents);
        } catch (BackupException $exception) {
            $this->flash->set([$exception->getMessage()]);

            return $this->redirect();
        } catch (RuntimeException) {
            $this->flash->set(['No se pudo acceder al respaldo seleccionado.']);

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
