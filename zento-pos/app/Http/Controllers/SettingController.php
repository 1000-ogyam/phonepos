<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SettingsRepository;
use App\Services\ShopResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', [
            'branches' => Branch::query()->orderBy('name')->get(),
            'methods' => payment_methods(),
        ]);
    }

    public function update(SettingsRequest $request, SettingsRepository $settings, ActivityLogger $log)
    {
        $payload = [
            'business_name' => $request->input('business_name'),
            'business_address' => $request->input('business_address'),
            'business_phone' => $request->input('business_phone'),
            'receipt_footer' => $request->input('receipt_footer'),
            'currency_code' => $request->input('currency_code'),
            'currency_symbol' => $request->input('currency_symbol'),
            'tax_enabled' => $request->boolean('tax_enabled') ? '1' : '0',
            'tax_rate' => $request->input('tax_rate', 0),
            'receipt_paper' => $request->input('receipt_paper'),
            'payment_methods' => array_values($request->input('payment_methods', [])),
            'sms_admin_phone' => $request->input('sms_admin_phone'),
            'sms_sender' => $request->input('sms_sender'),
        ];

        if ($request->filled('sms_api_key')) {
            $payload['sms_api_key'] = $request->input('sms_api_key');
        }

        if ($request->hasFile('logo')) {
            $previous = setting('business_logo');

            if ($previous) {
                Storage::disk('public')->delete($previous);
            }

            $payload['business_logo'] = $request->file('logo')->store('brand', 'public');
        }

        $settings->setMany($payload);
        $log->log('settings.updated', 'Updated business settings');

        return back()->with('success', 'Settings saved.');
    }

    public function empty(Request $request, ShopResetService $reset): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $request->validate([
            'confirm' => ['required', 'in:EMPTY'],
        ], [
            'confirm.in' => 'Type EMPTY to remove the shop records.',
        ]);

        $reset->empty($request->user());

        return redirect()->route('dashboard')->with('success', 'The shop records were removed. Your sign-in, name, and logo are still here. Add your branches and products when you are ready.');
    }

    public function logo(): BinaryFileResponse
    {
        $full = business_logo_file();
        abort_unless($full, 404);

        return response()->file($full, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function backup(): StreamedResponse
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'settings' => Setting::query()->get(['key', 'value']),
            'branches' => Branch::query()->get(),
            'users' => User::query()->get(['id', 'name', 'email', 'phone', 'role_id', 'branch_id', 'is_active']),
            'products' => Product::query()->get(),
            'units' => ProductUnit::query()->get(),
            'customers' => Customer::query()->get(),
            'sales' => Sale::query()->with(['items', 'payments'])->get(),
            'expenses' => Expense::query()->get(),
            'dealers' => Dealer::query()->with(['supplyItems', 'payments'])->get(),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, 'zento-backup-'.now()->format('Ymd-His').'.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
