<?php

declare(strict_types=1);

namespace App\Http\Handlers;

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

final readonly class CreateBackup implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private DatabaseBackup $databaseBackup,
        private BackupStorage $storage,
        private Flash $flash,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $this->storage->save($this->databaseBackup->create());
        } catch (RuntimeException $exception) {
            $this->flash->set([$exception->getMessage()]);

            return $this->responseFactory->createResponse()->withHeader(
                'location',
                '/respaldos',
            );
        }

        return $this->responseFactory->createResponse()->withHeader(
            'location',
            '/respaldos?creado=1',
        );
    }
}
