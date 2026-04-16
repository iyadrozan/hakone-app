<?php

namespace App\Services;

use App\Models\Transaction;
use Exception;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized');
        Config::$is3ds = (bool) config('midtrans.is_3ds');
    }

    /**
     * @throws Exception
     */
    public function createSnapToken(Transaction $transaction): string
    {
        try {
            $transaction->loadMissing(['renter.user', 'unit']);

            $midtransOrderId = $transaction->midtrans_order_id ?: $transaction->invoice_number;
            $renterUser = $transaction->renter?->user;

            $parameters = [
                'transaction_details' => [
                    'order_id' => $midtransOrderId,
                    'gross_amount' => $transaction->amount,
                ],
                'customer_details' => [
                    'first_name' => $renterUser?->name ?? $transaction->renter?->fullName() ?? 'Renter Hakone',
                    'email' => $renterUser?->email,
                    'phone' => $renterUser?->phone,
                ],
                'item_details' => [[
                    'id' => (string) $transaction->unit_id,
                    'price' => $transaction->amount,
                    'quantity' => 1,
                    'name' => $transaction->unit?->name ?? 'Tagihan Sewa',
                ]],
            ];

            $snapToken = Snap::getSnapToken($parameters);

            $transaction->update([
                'midtrans_order_id' => $midtransOrderId,
                'midtrans_snap_token' => $snapToken,
            ]);

            return $snapToken;
        } catch (\Throwable $throwable) {
            throw new Exception('Gagal membuat Snap Token Midtrans.', previous: $throwable);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws Exception
     */
    public function handleWebhook(array $payload): void
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.config('midtrans.server_key'));

        if ($signatureKey === '' || ! hash_equals($expectedSignature, $signatureKey)) {
            throw new Exception('Signature Midtrans tidak valid.');
        }

        /** @var Transaction|null $transaction */
        $transaction = Transaction::query()
            ->where('midtrans_order_id', $orderId)
            ->first();

        if ($transaction === null) {
            throw new Exception('Transaksi Midtrans tidak ditemukan.');
        }

        $this->applyTransactionStatus($transaction, $payload);
    }

    /**
     * @throws Exception
     */
    public function syncTransactionStatus(Transaction $transaction): Transaction
    {
        if (blank($transaction->midtrans_order_id)) {
            throw new Exception('Order Midtrans belum tersedia untuk transaksi ini.');
        }

        try {
            $statusResponse = MidtransTransaction::status($transaction->midtrans_order_id);
        } catch (\Throwable $throwable) {
            throw new Exception('Gagal mengambil status transaksi dari Midtrans.', previous: $throwable);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($statusResponse, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        $this->applyTransactionStatus($transaction, $payload);

        return $transaction->fresh() ?? $transaction;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyTransactionStatus(Transaction $transaction, array $payload): void
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $paymentMethod = (string) ($payload['payment_type'] ?? $payload['payment_method'] ?? '');

        $updates = [
            'payment_method' => $paymentMethod !== '' ? $paymentMethod : $transaction->payment_method,
            'midtrans_transaction_id' => $payload['transaction_id'] ?? $transaction->midtrans_transaction_id,
        ];

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            $updates['status'] = Transaction::STATUS_PAID;
            $updates['paid_at'] = $transaction->paid_at ?? now();
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $updates['status'] = Transaction::STATUS_CANCELLED;
        } elseif ($transactionStatus === 'pending') {
            $updates['status'] = Transaction::STATUS_PENDING;
        }

        $transaction->update($updates);
    }
}
