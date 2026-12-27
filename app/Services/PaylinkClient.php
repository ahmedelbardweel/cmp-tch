<?php

namespace App\Services;

use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;

/**
 * Single entry point for every Paylink.sa call (store orders and subscriptions).
 */
class PaylinkClient
{
    public function gateway(): ?PaymentGateway
    {
        return PaymentGateway::where('code', 'paylink')->first();
    }

    public function isConfigured(?PaymentGateway $gateway): bool
    {
        return $gateway !== null
            && ! empty($gateway->config['api_id'])
            && ! empty($gateway->config['secret_key']);
    }

    /**
     * The built-in payment simulator marks orders as paid without charging anyone,
     * so it must never be reachable on a deployed site.
     */
    public function simulatorAllowed(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    /**
     * @param  array{amount: float, callback_url: string, cancel_url: string, email: string, phone: string, name: string, note: string, order_number: string, title: string}  $data
     * @return array{url: string, transaction_no: string}|null
     */
    public function createInvoice(PaymentGateway $gateway, array $data): ?array
    {
        try {
            $token = $this->authToken($gateway);
            if (! $token) {
                return null;
            }

            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->post($this->baseUrl($gateway).'/api/addInvoice', [
                    'amount' => $data['amount'],
                    'callBackUrl' => $data['callback_url'],
                    'cancelUrl' => $data['cancel_url'],
                    'clientEmail' => $data['email'],
                    'clientMobile' => $data['phone'],
                    'clientName' => $data['name'],
                    'note' => $data['note'],
                    'orderNumber' => $data['order_number'],
                    'products' => [
                        ['title' => $data['title'], 'price' => $data['amount'], 'qty' => 1],
                    ],
                ]);

            // Without the transaction number the payment could never be verified later.
            if ($res->successful() && $res->json('url') && $res->json('transactionNo')) {
                return [
                    'url' => (string) $res->json('url'),
                    'transaction_no' => (string) $res->json('transactionNo'),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /**
     * Verify an invoice we created ourselves. $transactionNo must come from our database,
     * never from the request: any paid invoice would otherwise unlock any order.
     *
     * @return bool|null true = paid, false = not paid, null = Paylink could not be reached
     */
    public function verify(PaymentGateway $gateway, string $transactionNo, string $orderNumber, float $amount): ?bool
    {
        try {
            $token = $this->authToken($gateway);
            if (! $token) {
                return null;
            }

            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get($this->baseUrl($gateway).'/api/getInvoice/'.rawurlencode($transactionNo));

            if (! $res->successful()) {
                return null;
            }
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (strtolower((string) $res->json('orderStatus')) !== 'paid') {
            return false;
        }

        $paidOrder = $res->json('gatewayOrderRequest.orderNumber');
        if ($paidOrder !== null && (string) $paidOrder !== $orderNumber) {
            return false;
        }

        $paidAmount = $res->json('amount');

        return $paidAmount === null || round((float) $paidAmount, 2) >= round($amount, 2);
    }

    private function baseUrl(PaymentGateway $gateway): string
    {
        return $gateway->mode === 'live'
            ? 'https://restapi.paylink.sa'
            : 'https://restpilot.paylink.sa';
    }

    private function authToken(PaymentGateway $gateway): ?string
    {
        $res = Http::acceptJson()
            ->timeout(15)
            ->post($this->baseUrl($gateway).'/api/auth', [
                'apiId' => (string) $gateway->config['api_id'],
                'secretKey' => (string) $gateway->config['secret_key'],
                'persistToken' => false,
            ]);

        return $res->successful() && $res->json('id_token') ? (string) $res->json('id_token') : null;
    }
}
