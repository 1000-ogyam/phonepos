<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SmsPurchase;
use App\Models\SmsUsage;
use App\Models\User;
use App\Services\SettingsRepository;
use App\Services\SmsWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsWalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_owner_sees_sms_usage_and_other_roles_cannot_open_it(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $this->actingAs($owner)->get(route('sms.index'))
            ->assertOk()
            ->assertSee('SMS left')
            ->assertSee('Buy SMS')
            ->assertSee('Pay with Paystack')
            ->assertDontSee('Arkesel account')
            ->assertDontSee('Price and Paystack');

        $this->actingAs($cashier)->get(route('sms.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('sms.buy'), ['sms_count' => 100])->assertForbidden();
    }

    public function test_a_sale_uses_one_sms_credit_and_records_the_cost(): void
    {
        Http::fake([
            'sms.arkesel.com/*' => Http::response(['status' => 'success', 'data' => ['id' => 'msg_1']], 200),
        ]);

        app(SettingsRepository::class)->setMany([
            'sms_api_key' => 'test-key',
            'sms_admin_phone' => '0244000000',
            'sms_sender' => 'Prodesk24',
        ]);
        app(SmsWalletService::class)->addCredits(30);

        $this->sellCable();

        $this->assertSame(29, app(SmsWalletService::class)->credits());
        $this->assertSame(1, SmsUsage::query()->where('status', 'sent')->count());
        $this->assertEquals(0.05, (float) SmsUsage::query()->where('status', 'sent')->value('cost'));
    }

    public function test_a_sale_still_completes_when_sms_credits_are_finished(): void
    {
        Http::fake();

        app(SettingsRepository::class)->setMany([
            'sms_api_key' => 'test-key',
            'sms_admin_phone' => '0244000000',
            'sms_sender' => 'Prodesk24',
        ]);

        $this->sellCable();

        Http::assertSent(function ($request) {
            return str_contains((string) $request['message'], 'SMS balance is finished');
        });
        $this->assertSame(0, app(SmsWalletService::class)->credits());
        $this->assertSame(1, SmsUsage::query()->where('status', 'no_credit')->count());
    }

    public function test_the_owner_is_texted_once_when_sms_credits_run_low(): void
    {
        Http::fake([
            'sms.arkesel.com/*' => Http::response(['status' => 'success'], 200),
        ]);

        app(SettingsRepository::class)->setMany([
            'sms_api_key' => 'test-key',
            'sms_admin_phone' => '0244000000',
            'sms_sender' => 'Prodesk24',
        ]);
        app(SmsWalletService::class)->addCredits(21);

        $this->sellCable();

        $this->assertSame(20, app(SmsWalletService::class)->credits());
        Http::assertSentCount(2);
        $this->assertSame(1, collect(Http::recorded())->filter(
            fn ($pair) => str_contains((string) $pair[0]['message'], 'SMS left')
        )->count());

        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $this->actingAs($owner)->get(route('sms.index'))
            ->assertOk()
            ->assertSee('Only 20 SMS left');

        $this->sellCable();

        $this->assertSame(1, collect(Http::recorded())->filter(
            fn ($pair) => str_contains((string) $pair[0]['message'], 'SMS left')
        )->count());
    }

    public function test_paystack_callback_adds_credits_once(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        app(SettingsRepository::class)->setMany([
            'paystack_secret_key' => 'sk_test_secret',
            'paystack_public_key' => 'pk_test_public',
        ]);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/testref',
                    'access_code' => 'testref',
                    'reference' => 'ignored',
                ],
            ], 200),
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => 500,
                    'currency' => 'GHS',
                ],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->postJson(route('sms.buy'), ['sms_count' => 100])
            ->assertOk()
            ->assertJsonPath('access_code', 'testref');

        $purchase = SmsPurchase::query()->first();
        $this->assertNotNull($purchase);
        $this->assertSame('pending', $purchase->status);
        $this->assertEquals(5.00, (float) $purchase->amount);

        $this->actingAs($owner)
            ->postJson(route('sms.paystack.confirm'), ['reference' => $purchase->reference])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(100, app(SmsWalletService::class)->credits());
        $this->assertSame('paid', $purchase->fresh()->status);

        $this->actingAs($owner)
            ->get(route('sms.paystack.callback', ['reference' => $purchase->reference]))
            ->assertRedirect(route('sms.index'));

        $this->assertSame(100, app(SmsWalletService::class)->credits());
    }

    public function test_a_blank_paystack_secret_keeps_the_saved_key(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)->put(route('sms.keys'), [
            'unit_cost' => 0.05,
            'paystack_public_key' => 'pk_test_public',
            'paystack_secret_key' => 'sk_test_secret',
        ])->assertRedirect();

        $this->actingAs($owner)->put(route('sms.keys'), [
            'unit_cost' => 0.06,
            'paystack_public_key' => '',
            'paystack_secret_key' => '',
        ])->assertRedirect();

        $this->assertSame('sk_test_secret', setting('paystack_secret_key'));
        $this->assertSame('pk_test_public', setting('paystack_public_key'));
        $this->assertEquals(0.06, app(SmsWalletService::class)->unitCost());

        $this->actingAs($owner)->get(route('sms.index'))
            ->assertOk()
            ->assertDontSee('sk_test_secret')
            ->assertDontSee('Price and Paystack');
    }

    private function sellCable(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();

        $this->actingAs($cashier)->post(route('pos.checkout'), [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 1,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 35,
        ])->assertRedirect();
    }
}
