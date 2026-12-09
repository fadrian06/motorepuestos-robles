<?php

declare(strict_types=1);

namespace App\Http\Handlers;

use Leaf\Auth;
use Leaf\Flash;
use NoDiscard;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use UnexpectedValueException;
use Twig\Environment;

final readonly class ViewPurchase implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Auth $auth,
        private Environment $environment,
        private Flash $flash,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $purchaseId = (int) $request->getAttribute('id');
        $db = $this->auth->db();

        /** @var array[] */
        $purchases = $db->query('
            SELECT
                p.id,
                p.supplier_invoice_code,
                p.created_at,
                p.verified_at,
                s.name AS supplier_name,
                s.alias AS supplier_alias,
                u.email AS user_email
            FROM purchases p
            INNER JOIN suppliers s ON p.supplier_id = s.id
            INNER JOIN users u ON p.user_id = u.id
            WHERE p.id = ' . $purchaseId)->all();

        $purchase = $purchases[0] ?? null;

        if (!$purchase) {
            return $this->responseFactory->createResponse(404);
        }

        /** @var array[] */
        $items = $db->query('
            SELECT
                pi.id,
                pi.quantity,
                pi.cost,
                (pi.quantity * pi.cost) AS subtotal,
                pr.name AS product_name,
                pr.category AS product_category
            FROM purchases_items pi
            INNER JOIN products pr ON pi.product_id = pr.id
            WHERE pi.purchase_id = '
        . $purchaseId
        . '
            ORDER BY pi.id ASC
        ')->all();

        $totalUSD = 0.0;
        foreach ($items as $item) {
            if (!array_key_exists('subtotal', $item) || !is_numeric($item['subtotal'])) {
                throw new UnexpectedValueException('Purchase item subtotal must be numeric.');
            }

            $totalUSD += (float) $item['subtotal'];
        }

        $html = $this->environment->render('pages/view-purchase.twig', [
            'purchase' => $purchase,
            'items' => $items,
            'totalUSD' => $totalUSD,
            'flash' => $this->flash->display(),
        ]);

        $response = $this->responseFactory->createResponse();
        $response->getBody()->write($html);

        return $response;
    }
}
