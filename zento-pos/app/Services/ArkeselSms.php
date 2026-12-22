<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ArkeselSms
{
    public function __construct(private SmsWalletService $wallet) {}

    public function notifySale(Sale $sale): void
    {
        $sale->loadMissing(['branch', 'user']);

        $this->send(
            sprintf(
                'Sale %s GHS %s at %s by %s. %s.',
                $sale->receipt_no,
                number_format((float) $sale->total, 2),
                $sale->branch?->name ?: 'the shop',
                $sale->user?->name ?: 'staff',
                ucfirst((string) $sale->payment_method),
            ),
            $sale,
        );
    }

    public function sendTest(): bool
    {
        return $this->send('ProdeskPOS test: sale texts are connected.');
    }

    public function balance(): ?array
    {
        $key = trim((string) setting('sms_api_key', ''));

        if ($key === '') {
            return null;
        }

        try {
            $response = Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(8)
                ->get('https://sms.arkesel.com/api/v2/clients/balance-details');

            if (! $response->successful() || $response->json('status') !== 'success') {
                return null;
            }

            return [
                'sms_balance' => $response->json('data.sms_balance'),
                'main_balance' => $response->json('data.main_balance'),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function send(string $message, ?Sale $sale = null): bool
    {
        $this->wallet->ensureTables();
        $held = false;

        try {
            $key = trim((string) setting('sms_api_key', ''));
            $phone = $this->recipient((string) setting('sms_admin_phone', ''));

            if ($key === '' || $phone === null) {
                return false;
            }

            $sender = trim((string) setting('sms_sender', ''));
            $sender = preg_replace('/[^A-Za-z0-9 ]/', '', $sender) ?: '';
            $sender = mb_substr($sender !== '' ? $sender : 'ProdeskPOS', 0, 11);
            $parts = $this->parts($message);
            $cost = round($parts * $this->wallet->unitCost(), 4);

            if (! $this->wallet->reserve($parts)) {
                $this->wallet->recordUsage([
                    'sale_id' => $sale?->id,
                    'receipt_no' => $sale?->receipt_no,
                    'recipient' => $phone,
                    'sender' => $sender,
                    'message' => $message,
                    'status' => 'no_credit',
                    'cost' => 0,
                ]);
                $this->notifyOwnerIfLow();

                return false;
            }

            $held = $parts;

            $response = Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(8)
                ->post('https://sms.arkesel.com/api/v2/sms/send', [
                    'sender' => $sender,
                    'message' => $message,
                    'recipients' => [$phone],
                ]);

            $status = strtolower((string) $response->json('status'));
            $sent = $response->successful() && ! in_array($status, ['error', 'failed'], true);

            if (! $sent) {
                $this->wallet->refund($parts);
                $held = false;
                $this->wallet->recordUsage([
                    'sale_id' => $sale?->id,
                    'receipt_no' => $sale?->receipt_no,
                    'recipient' => $phone,
                    'sender' => $sender,
                    'message' => $message,
                    'status' => 'failed',
                    'cost' => 0,
                ]);

                return false;
            }

            $this->wallet->recordUsage([
                'sale_id' => $sale?->id,
                'receipt_no' => $sale?->receipt_no,
                'recipient' => $phone,
                'sender' => $sender,
                'message' => $message,
                'status' => 'sent',
                'cost' => $cost,
                'provider_id' => $response->json('data.id'),
            ]);
            $held = false;
            $this->notifyOwnerIfLow();

            return true;
        } catch (Throwable $exception) {
            if ($held) {
                $this->wallet->refund((int) $held);
            }
            Log::warning('Sale text was not sent.', ['receipt' => $sale?->receipt_no]);

            return false;
        }
    }

    public function parts(string $message): int
    {
        $unicode = (bool) preg_match('/[^\x0A\x0D\x20-\x7E]/', $message);
        $length = mb_strlen($message);

        if ($unicode) {
            return $length <= 70 ? 1 : (int) ceil($length / 67);
        }

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }

    private function notifyOwnerIfLow(): void
    {
        $state = $this->wallet->alertState();
        $previous = (string) setting('sms_alert_state', 'none');

        if ($state === 'none') {
            if ($previous !== 'none') {
                app(SettingsRepository::class)->set('sms_alert_state', 'none');
            }

            return;
        }

        if ($previous === $state || ($previous === 'empty' && $state === 'low')) {
            return;
        }

        $credits = $this->wallet->credits();
        $message = $state === 'empty'
            ? 'ProdeskPOS: SMS balance is finished. Sale texts are paused until you buy more.'
            : 'ProdeskPOS: only '.$credits.' SMS left. Buy more on the SMS page so sale texts keep going.';

        if ($this->sendAlert($message)) {
            app(SettingsRepository::class)->set('sms_alert_state', $state);
        }
    }

    private function sendAlert(string $message): bool
    {
        try {
            $key = trim((string) setting('sms_api_key', ''));
            $phone = $this->recipient((string) setting('sms_admin_phone', ''));

            if ($key === '' || $phone === null) {
                return false;
            }

            $sender = trim((string) setting('sms_sender', ''));
            $sender = preg_replace('/[^A-Za-z0-9 ]/', '', $sender) ?: '';
            $sender = mb_substr($sender !== '' ? $sender : 'ProdeskPOS', 0, 11);

            $response = Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(8)
                ->post('https://sms.arkesel.com/api/v2/sms/send', [
                    'sender' => $sender,
                    'message' => $message,
                    'recipients' => [$phone],
                ]);

            $status = strtolower((string) $response->json('status'));

            return $response->successful() && ! in_array($status, ['error', 'failed'], true);
        } catch (Throwable) {
            return false;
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
