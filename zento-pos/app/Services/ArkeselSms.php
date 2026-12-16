<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ArkeselSms
{
    public function notifySale(Sale $sale): void
    {
        try {
            $key = trim((string) setting('sms_api_key', ''));
            $phone = $this->recipient((string) setting('sms_admin_phone', ''));

            if ($key === '' || $phone === null) {
                return;
            }

            $sale->loadMissing(['branch', 'user']);
            $sender = trim((string) setting('sms_sender', ''));
            $sender = preg_replace('/[^A-Za-z0-9 ]/', '', $sender) ?: '';
            $sender = mb_substr($sender !== '' ? $sender : 'ProdeskPOS', 0, 11);

            Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(8)
                ->post('https://sms.arkesel.com/api/v2/sms/send', [
                    'sender' => $sender,
                    'message' => sprintf(
                        'Sale %s %s at %s by %s. %s.',
                        $sale->receipt_no,
                        money($sale->total),
                        $sale->branch?->name ?: 'the shop',
                        $sale->user?->name ?: 'staff',
                        ucfirst((string) $sale->payment_method),
                    ),
                    'recipients' => [$phone],
                ]);
        } catch (Throwable $exception) {
            Log::warning('Sale text was not sent.', ['receipt' => $sale->receipt_no]);
        }
    }

    private function recipient(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '233'.substr($digits, 1);
        }

        if (strlen($digits) < 10) {
            return null;
        }

        return $digits;
    }
}
