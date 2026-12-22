<?php

namespace App\Http\Controllers;

use App\Models\SmsPurchase;
use App\Models\SmsUsage;
use App\Services\ActivityLogger;
use App\Services\ArkeselSms;
use App\Services\PaystackSms;
use App\Services\SettingsRepository;
use App\Services\SmsWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class SmsController extends Controller
{
    public function index(SmsWalletService $wallet, PaystackSms $paystack): View
    {
        $wallet->ensureTables();

        return view('sms.index', [
            'credits' => $wallet->credits(),
            'unitCost' => $wallet->unitCost(),
            'value' => $wallet->value(),
            'usedToday' => SmsUsage::query()->where('status', 'sent')->whereDate('created_at', today())->count(),
            'usedTotal' => SmsUsage::query()->where('status', 'sent')->count(),
            'spentTotal' => (float) SmsUsage::query()->where('status', 'sent')->sum('cost'),
            'usages' => SmsUsage::query()->latest()->paginate(10, ['*'], 'usage'),
            'purchases' => SmsPurchase::query()->with('user')->latest()->paginate(8, ['*'], 'buy'),
            'paystackReady' => $paystack->ready(),
        ]);
    }

    public function buy(Request $request, PaystackSms $paystack, ActivityLogger $log): JsonResponse
    {
        $data = $request->validate([
            'sms_count' => ['required', 'integer', 'min:20', 'max:20000'],
        ]);

        try {
            $payment = $paystack->start($request->user(), (int) $data['sms_count']);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $log->log('sms.buy', 'Started a Paystack payment for '.$data['sms_count'].' SMS');

        return response()->json($payment);
    }

    public function confirm(Request $request, PaystackSms $paystack): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:80'],
        ]);

        if ($paystack->complete($data['reference'])) {
            $request->session()->flash('success', 'SMS credits were added.');

            return response()->json([
                'ok' => true,
                'redirect' => route('sms.index'),
            ]);
        }

        return response()->json(['message' => 'That Paystack payment was not confirmed.'], 422);
    }

    public function callback(Request $request, PaystackSms $paystack): RedirectResponse
    {
        $reference = trim((string) $request->query('reference', $request->query('trxref', '')));

        if ($reference !== '' && $paystack->complete($reference)) {
            return redirect()->route('sms.index')->with('success', 'SMS credits were added.');
        }

        return redirect()->route('sms.index')->with('error', 'That Paystack payment was not confirmed.');
    }

    public function webhook(Request $request, PaystackSms $paystack): Response
    {
        $payload = $request->getContent();

        if (! $paystack->validSignature($payload, $request->header('x-paystack-signature'))) {
            return response('Invalid signature', 401);
        }

        $event = json_decode($payload, true);
        $reference = (string) data_get($event, 'data.reference', '');

        if (($event['event'] ?? '') === 'charge.success' && $reference !== '') {
            $paystack->complete($reference);
        }

        return response('ok');
    }

    public function keys(Request $request, SettingsRepository $settings, ActivityLogger $log): RedirectResponse
    {
        $data = $request->validate([
            'paystack_public_key' => ['nullable', 'string', 'max:120'],
            'paystack_secret_key' => ['nullable', 'string', 'max:120'],
            'unit_cost' => ['required', 'numeric', 'min:0.01', 'max:5'],
        ]);

        $payload = [];

        if ($request->filled('paystack_public_key')) {
            $payload['paystack_public_key'] = $data['paystack_public_key'];
        }

        if ($request->filled('paystack_secret_key')) {
            $payload['paystack_secret_key'] = $data['paystack_secret_key'];
        }

        if ($payload !== []) {
            $settings->setMany($payload);
        }

        app(SmsWalletService::class)->setUnitCost((float) $data['unit_cost']);
        $log->log('sms.settings', 'Updated SMS price or Paystack keys');

        return back()->with('success', 'SMS settings saved.');
    }

    public function test(ArkeselSms $sms): RedirectResponse
    {
        if ($sms->sendTest()) {
            return back()->with('success', 'A test text was sent to the admin phone.');
        }

        return back()->with('error', 'The test text was not sent. Check the Arkesel settings, admin phone, and SMS credits.');
    }
}
