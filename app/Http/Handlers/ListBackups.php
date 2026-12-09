<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use App\Http\Middleware\VerifyBackupCsrf;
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
use Twig\Environment;

final readonly class ListBackups implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Environment $environment,
        private Flash $flash,
        private DatabaseBackup $databaseBackup,
        private BackupStorage $storage,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $storageError = null;
        $backups = [];

        try {
            $backups = $this->storage->list();
        } catch (RuntimeException $exception) {
            $storageError = $exception->getMessage();
        }

        $html = $this->environment->render('pages/backups.twig', [
            'active' => '/respaldos',
            'driver' => $this->databaseBackup->driver(),
            'flash' => $this->flash->display(),
            'backups' => $backups,
            'storageError' => $storageError,
            'csrfToken' => VerifyBackupCsrf::token(),
            'created' => ($request->getQueryParams()['creado'] ?? null) === '1',
        ]);

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($html);

        return $response->withHeader('cache-control', 'no-store');
    }
}
