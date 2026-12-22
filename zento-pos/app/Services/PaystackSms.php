<?php

namespace App\Services;

use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaystackSms
{
    public function __construct(private SmsWalletService $wallet) {}

    public function ready(): bool
    {
        return $this->secret() !== '' && $this->publicKey() !== '';
    }

    public function secret(): string
    {
        return trim((string) setting('paystack_secret_key', ''));
    }

    public function publicKey(): string
    {
        return trim((string) setting('paystack_public_key', ''));
    }

    public function start(User $user, int $smsCount): array
    {
        $this->wallet->ensureTables();

        if (! $this->ready()) {
            throw new RuntimeException('Save the Paystack public and secret keys before buying SMS.');
        }

        $unit = $this->wallet->unitCost();
        $amount = round($smsCount * $unit, 2);
        $reference = 'SMS-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8));

        $purchase = SmsPurchase::query()->create([
            'user_id' => $user->id,
            'sms_count' => $smsCount,
            'unit_cost' => $unit,
            'amount' => $amount,
            'reference' => $reference,
            'status' => 'pending',
        ]);

        $response = Http::withToken($this->secret())
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $this->checkoutEmail($user),
                'amount' => (int) round($amount * 100),
                'currency' => 'GHS',
                'reference' => $reference,
                'callback_url' => route('sms.paystack.callback'),
                'channels' => ['mobile_money', 'card', 'bank'],
                'metadata' => [
                    'sms_count' => $smsCount,
                    'purchase_id' => $purchase->id,
                ],
            ]);

        $accessCode = (string) $response->json('data.access_code');

        if (! $response->successful() || $accessCode === '') {
            $purchase->update(['status' => 'failed']);
            throw new RuntimeException('Paystack could not start this payment.');
        }

        return [
            'access_code' => $accessCode,
            'reference' => $reference,
        ];
    }

    public function complete(string $reference): bool
    {
        $this->wallet->ensureTables();
        $purchase = SmsPurchase::query()->where('reference', $reference)->first();

        if (! $purchase) {
            return false;
        }

        if ($purchase->status === 'paid') {
            return true;
        }

        if (! $this->ready()) {
            return false;
        }

        $response = Http::withToken($this->secret())
            ->acceptJson()
            ->timeout(15)
            ->get('https://api.paystack.co/transaction/verify/'.$reference);

        $paid = $response->successful()
            && $response->json('data.status') === 'success'
            && (int) $response->json('data.amount') === (int) round(((float) $purchase->amount) * 100)
            && strtoupper((string) $response->json('data.currency')) === 'GHS';

        if (! $paid) {
            if ($purchase->status === 'pending' && $response->json('data.status') === 'failed') {
                $purchase->update(['status' => 'failed']);
            }

            return false;
        }

        $this->wallet->markPaid($purchase);

        return true;
    }

    private function checkoutEmail(User $user): string
    {
        $email = strtolower(trim((string) $user->email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) && ! str_ends_with($email, '.test')) {
            return $email;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'pos26.shop';

        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $host = 'pos26.shop';
        }

        return 'sms@'.$host;
    }

    public function validSignature(string $payload, ?string $signature): bool
    {
        $secret = $this->secret();

        if ($secret === '' || ! is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }
}
