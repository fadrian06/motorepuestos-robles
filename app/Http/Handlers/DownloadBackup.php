<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use App\Services\BackupException;
use App\Services\BackupStorage;
use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final readonly class DownloadBackup implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private BackupStorage $storage,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $name = (string) $request->getAttribute('name');

        try {
            $contents = $this->storage->read($name);
        } catch (BackupException) {
            return $this->responseFactory->createResponse(404);
        } catch (RuntimeException) {
            return $this->responseFactory->createResponse(500);
        }

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($contents);

        return $response
            ->withHeader('content-type', 'application/json; charset=utf-8')
            ->withHeader(
                'content-disposition',
                'attachment; filename="' . $name . '"',
            )
            ->withHeader('cache-control', 'no-store');
    }
}
