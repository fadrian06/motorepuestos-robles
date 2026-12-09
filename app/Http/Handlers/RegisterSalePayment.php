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

/**
 * @mago-expect lint:kan-defect
 * @mago-expect lint:halstead
 */
final readonly class RegisterSalePayment implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private Auth $auth,
        private Flash $flash,
    ) {}

    #[Override]
    #[NoDiscard]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return $this->responseFactory->createResponse(405);
        }

        $saleId = (int) $request->getAttribute('id');
        $db = $this->auth->db();

        /** @var array[] */
        $sales = $db->query('
            SELECT
                s.id,
                s.exchange_rate_id,
                er.usd_ves,
                er.usd_cop
            FROM sales s
            INNER JOIN exchange_rates er ON s.exchange_rate_id = er.id
            WHERE s.id = ' . $saleId
        )->all();

        $sale = $sales[0] ?? null;
        if (!$sale) {
            return $this->responseFactory->createResponse(404);
        }

        /** @var array */
        $body = $request->getParsedBody();
        /** @var string[] */
        $amounts = (array) ($body['payment_amount'] ?? []);
        /** @var string[] */
        $currencies = (array) ($body['payment_currency'] ?? []);

        $rateVES = (float) $sale['usd_ves'];
        $rateCOP = (float) $sale['usd_cop'];
        $newPayments = [];
        $newPaymentsUSD = 0.0;

        foreach ($amounts as $index => $rawAmount) {
            $amount = (float) trim((string) $rawAmount);
            $currency = strtolower(trim((string) ($currencies[$index] ?? '')));

            if ($amount <= 0) {
                $this->flash->set([
                    'payment' => 'El monto del pago debe ser mayor a 0.',
                ]);

                return $this->redirect($saleId);
            }

            if (!in_array($currency, ['usd', 'cop', 'ves'], strict: true)) {
                $this->flash->set([
                    'payment' => 'Moneda de pago inválida (debe ser USD, COP o VES).',
                ]);

                return $this->redirect($saleId);
            }

            $amountUSD = match ($currency) {
                'usd' => $amount,
                'ves' => $rateVES > 0 ? $amount / $rateVES : 0.0,
                'cop' => $rateCOP > 0 ? $amount / $rateCOP : 0.0,
            };

            if ($amountUSD <= 0) {
                $this->flash->set([
                    'payment' => 'La tasa registrada no permite convertir este monto a USD.',
                ]);

                return $this->redirect($saleId);
            }

            $newPayments[] = [
                'amount' => $amount,
                'currency' => $currency,
            ];
            $newPaymentsUSD += $amountUSD;
        }

        if ($newPayments === []) {
            $this->flash->set([
                'payment' => 'Debes registrar al menos un pago.',
            ]);

            return $this->redirect($saleId);
        }

        /** @var array[] */
        $items = $db->query('
            SELECT quantity, product_price
            FROM sales_items
            WHERE sale_id = ' . $saleId
        )->all();

        $totalUSD = 0.0;
        foreach ($items as $item) {
            $totalUSD += (float) $item['quantity'] * (float) $item['product_price'];
        }

        /** @var array[] */
        $payments = $db->query('
            SELECT amount, currency
            FROM payments
            WHERE sale_id = ' . $saleId
        )->all();

        $totalPaidUSD = 0.0;
        foreach ($payments as $payment) {
            $paidAmount = (float) $payment['amount'];
            $paidCurrency = strtolower((string) $payment['currency']);
            $totalPaidUSD += match ($paidCurrency) {
                'usd' => $paidAmount,
                'ves' => $rateVES > 0 ? $paidAmount / $rateVES : 0.0,
                'cop' => $rateCOP > 0 ? $paidAmount / $rateCOP : 0.0,
            };
        }

        $balanceUSD = $totalUSD - $totalPaidUSD;
        if ($newPaymentsUSD > $balanceUSD + 0.000_001) {
            $this->flash->set([
                'payment' => 'El pago excede el saldo pendiente de $' . number_format(
                    num: max(0.0, $balanceUSD),
                    decimals: 2,
                    decimal_separator: '.',
                    thousands_separator: ',',
                ) . ' USD.',
            ]);

            return $this->redirect($saleId);
        }

        /** @var \PDO */
        $pdo = $db->connection();
        $pdo->beginTransaction();

        try {
            foreach ($newPayments as $payment) {
                $db->insert('payments')->params([
                    'sale_id' => $saleId,
                    'amount' => $payment['amount'],
                    'currency' => $payment['currency'],
                    'exchange_rate_id' => (int) $sale['exchange_rate_id'],
                ]);

                if (!$db->execute()) {
                    $pdo->rollBack();
                    $this->flash->set($db->errors());

                    return $this->redirect($saleId);
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->flash->set([
                'payment' => $e->getMessage(),
            ]);

                return $this->redirect($saleId);
        }

        $this->flash->set([
            'success' => 'Abono registrado correctamente.',
        ]);

        return $this->redirect($saleId);
    }

    private function redirect(int $saleId): ResponseInterface
    {
        return $this->responseFactory->createResponse()->withHeader(
            'location',
            "/ventas/{$saleId}",
        );
    }
}
