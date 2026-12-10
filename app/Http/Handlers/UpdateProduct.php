<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use Leaf\Auth;
use Leaf\Flash;
use Leaf\Form;
use NoDiscard;
use Override;
use PDOException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Twig\Environment;

final readonly class UpdateProduct implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Flash $flash,
        private Auth $auth,
        private Form $form,
        private Environment $environment,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $db = $this->auth->db();

        /** @var array */
        $requestBody = $request->getParsedBody();

        $productId = (int) $request->getAttribute('id');

        $db->select('products');

        /** @var false|array */
        $product = $db->find($productId);

        if (!$product) {
            return $this->responseFactory->createResponse(404);
        }

        switch ($request->getMethod()) {
            case 'GET':
                $flash = $this->flash->display();
                /** @var array[] $categoryRows */
                $categoryRows = $db->query('
                    SELECT DISTINCT category
                    FROM products
                    ORDER BY category
                ')->all();

                $html = $this->environment->render('pages/update-product.twig', [
                    'product' => $product,
                    'flash' => $flash,
                    'categories' => $categoryRows,
                ]);

                $response = $this->responseFactory->createResponse();
                $response->getBody()->write($html);

                return $response;

            case 'POST':
                $validated = $this->form->validate($requestBody, [
                    'name' => 'string',
                    'category' => 'optional|string',
                    'price' => 'string',
                ]);

                if (!$validated) {
                    $this->flash->set($this->form->errors());

                    return $this->responseFactory->createResponse(
                        400,
                    )->withHeader('location', "/productos/{$productId}");
                }

                $validated['category'] = trim((string) ($validated['category'] ?? '')) ?: null;
                $price = $validated['price'] ?? '';

                if (filter_var(
                    $price,
                    FILTER_VALIDATE_FLOAT,
                    ['options' => ['min_range' => 0.000_000_000_1]],
                ) === false) {
                    $this->flash->set([
                        'price' => 'El precio debe ser un número mayor que cero.',
                    ]);

                    return $this->responseFactory->createResponse(
                        400,
                    )->withHeader('location', "/productos/{$productId}");
                }

                $db
                    ->update('products')
                    ->params($validated)
                    ->where('id', $productId);

                $caseOnlyNameChange =
                    isset($product['name'], $validated['name'])
                    && $product['name'] !== $validated['name']
                    && self::normalizeProductName($product['name'])
                        === self::normalizeProductName($validated['name']);
                /** @var \PDO|null $pdo */
                $pdo = null;

                try {
                    if ($caseOnlyNameChange) {
                        $pdo = $db->connection();
                        $pdo->beginTransaction();

                        $db
                            ->update('products')
                            ->params([
                                'name' => "__actualizando_producto_{$productId}_"
                                    . bin2hex(random_bytes(8)),
                            ])
                            ->where('id', $productId);

                        if (!$db->execute()) {
                            $pdo->rollBack();
                            $this->flash->set($db->errors());

                            return $this->responseFactory->createResponse()->withHeader(
                                'location',
                                "/productos/{$productId}",
                            );
                        }

                        $db
                            ->update('products')
                            ->params($validated)
                            ->where('id', $productId);
                    }

                    $updated = $db->execute();

                    if ($pdo?->inTransaction()) {
                        $pdo->commit();
                    }
                } catch (PDOException $exception) {
                    if ($pdo?->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if (
                        $exception->getCode() === '23000'
                        && str_contains($exception->getMessage(), 'Duplicate entry')
                    ) {
                        $this->flash->set([
                            'name' => 'Ya existe un producto con ese nombre.',
                        ]);

                        return $this->responseFactory->createResponse()->withHeader(
                            'location',
                            "/productos/{$productId}",
                        );
                    }

                    throw $exception;
                }

                if (!$updated) {
                    $this->flash->set($db->errors());

                    return $this->responseFactory->createResponse()->withHeader(
                        'location',
                        "/productos/{$productId}",
                    );
                }

                return $this->responseFactory->createResponse()->withHeader(
                    'location',
                    '/productos',
                );

            default:
                return $this->responseFactory->createResponse(405);
        }
    }

    private static function normalizeProductName(string $name): string
    {
        return strtr(mb_strtolower(rtrim($name), 'UTF-8'), [
            'á' => 'a',
            'à' => 'a',
            'ä' => 'a',
            'â' => 'a',
            'é' => 'e',
            'è' => 'e',
            'ë' => 'e',
            'ê' => 'e',
            'í' => 'i',
            'ì' => 'i',
            'ï' => 'i',
            'î' => 'i',
            'ó' => 'o',
            'ò' => 'o',
            'ö' => 'o',
            'ô' => 'o',
            'ú' => 'u',
            'ù' => 'u',
            'ü' => 'u',
            'û' => 'u',
            'ñ' => 'n',
        ]);
    }
}
