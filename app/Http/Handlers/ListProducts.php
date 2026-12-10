<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use Leaf\Auth;
use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Twig\Environment;

final readonly class ListProducts implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Auth $auth,
        private Environment $environment,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $db = $this->auth->db();

        /** @var array[] $productRows */
        $productRows = $db->query('
            SELECT
                p.*,
                COALESCE(stock.available_quantity, 0) AS available_quantity
            FROM products p
            LEFT JOIN (
                SELECT
                    pi.product_id,
                    SUM(
                        CASE
                            WHEN pi.quantity - COALESCE(sold.total_sold, 0) - COALESCE(lost.total_lost, 0) > 0
                                THEN pi.quantity - COALESCE(sold.total_sold, 0) - COALESCE(lost.total_lost, 0)
                            ELSE 0
                        END
                    ) AS available_quantity
                FROM purchases_items pi
                INNER JOIN purchases pu ON pi.purchase_id = pu.id
                LEFT JOIN (
                    SELECT purchase_item_id, SUM(quantity) AS total_sold
                    FROM sales_items
                    GROUP BY purchase_item_id
                ) sold ON pi.id = sold.purchase_item_id
                LEFT JOIN (
                    SELECT purchase_item_id, SUM(quantity) AS total_lost
                    FROM products_losses
                    GROUP BY purchase_item_id
                ) lost ON pi.id = lost.purchase_item_id
                WHERE pu.verified_at IS NOT NULL
                GROUP BY pi.product_id
            ) stock ON p.id = stock.product_id
            ORDER BY p.name
        ')->all();

        /** @var array[] */
        $products = array_map(static function (array $product): array {
            return array_map(static function ($value) {
                return is_string($value)
                    ? mb_convert_encoding($value, 'UTF-8', 'UTF-8')
                    : $value;
            }, $product);
        }, $productRows);

        $html = $this->environment->render('pages/products.twig', [
            'products' => $products,
        ]);

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($html);

        return $response;
    }
}
