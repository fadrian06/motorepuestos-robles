<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use Leaf\Auth;
use Leaf\Flash;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Twig\Environment;

final readonly class Dashboard implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Environment $environment,
        private Flash $flash,
        private Auth $auth,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $flash = $this->flash->display();

        $db = $this->auth->db();
        $db->select('exchange_rates');

        /** @var false|array */
        $exchangeRate = $db->last();

        /** @var array[] */
        $inventorySummaryRows = $db->query('
            SELECT
                COUNT(p.id) AS total_products,
                COALESCE(SUM(CASE WHEN COALESCE(stock.available_quantity, 0) > 0 THEN 1 ELSE 0 END), 0) AS stocked_products,
                COALESCE(SUM(CASE WHEN COALESCE(stock.available_quantity, 0) <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_products,
                COALESCE(SUM(COALESCE(stock.available_quantity, 0)), 0) AS available_units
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
        ')->all();

        $inventorySummary = $inventorySummaryRows[0];

        $html = $this->environment->render('pages/dashboard.twig', [
            'flash' => $flash,
            'exchangeRate' => $exchangeRate,
            'inventorySummary' => $inventorySummary,
        ]);

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($html);

        return $response;
    }
}
