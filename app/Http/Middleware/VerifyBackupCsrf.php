<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final readonly class VerifyBackupCsrf implements MiddlewareInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
    ) {}

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
            throw new RuntimeException('No se pudo iniciar la sesión.');
        }

        if (($_SESSION['backup_csrf'] ?? null) === null) {
            $_SESSION['backup_csrf'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['backup_csrf'];
    }

    #[Override]
    #[NoDiscard]
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $body = $request->getParsedBody();
        $token = is_array($body) ? $body['csrf_token'] ?? null : null;

        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            return $this->responseFactory->createResponse(403);
        }

        return $handler->handle($request);
    }
}
