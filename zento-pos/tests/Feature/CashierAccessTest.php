<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CashierAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_cashier_can_sell_and_see_stock_but_cannot_change_records(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();

        $this->actingAs($cashier)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open POS')
            ->assertSee('My Sales')
            ->assertDontSee('Inventory')
            ->assertDontSee('Purchases')
            ->assertDontSee('SMS left');

        $this->actingAs($cashier)->get(route('sms.index'))->assertForbidden();

        $this->actingAs($cashier)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('inventory.purchases'))->assertForbidden();
        $this->actingAs($cashier)->get(route('inventory.movements'))->assertForbidden();

        $this->actingAs($cashier)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Customer Name')
            ->assertDontSee('Add customer');

        $this->actingAs($cashier)->post(route('customers.store'), [
            'name' => 'Should not save',
            'phone' => '0244000001',
        ])->assertForbidden();

        $this->actingAs($cashier)->post(route('cash.store'), [])->assertForbidden();
        $this->actingAs($cashier)->get(route('momo.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('inventory.stock-in.store'), [])->assertForbidden();

        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $this->actingAs($manager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Sales')
            ->assertDontSee('Inventory')
            ->assertDontSee('Purchases');
        $this->actingAs($manager)->get(route('cash.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('staff.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('sales.index'))->assertOk()->assertSee('My Sales');
    }

    public function test_a_cashier_sees_only_their_own_sales(): void
    {
        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $manager = User::query()->where('email', 'manager@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();
        $payload = fn (string $ref) => [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 1,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 35,
            'client_ref' => $ref,
        ];

        $this->actingAs($cashier)->followingRedirects()->post(route('pos.checkout'), $payload('cashier-sale'))->assertOk();
        $this->actingAs($manager)->followingRedirects()->post(route('pos.checkout'), $payload('manager-sale'))->assertOk();

        $mine = Sale::query()->where('client_ref', 'cashier-sale')->first();
        $theirs = Sale::query()->where('client_ref', 'manager-sale')->first();

        $listed = '';
        for ($page = 1; $page <= 3; $page++) {
            $response = $this->actingAs($cashier)->get(route('sales.index', ['page' => $page]));
            $response->assertOk()->assertSee('My Sales');
            $listed .= $response->getContent();
        }
        $this->assertStringContainsString($mine->receipt_no, $listed);
        $this->assertStringNotContainsString($theirs->receipt_no, $listed);
        $this->assertStringNotContainsString('Kwame Boateng', $listed);

        $this->actingAs($cashier)->get(route('sales.show', $mine))->assertOk()->assertDontSee('Edit sale');
        $this->actingAs($cashier)->get(route('sales.show', $theirs))->assertForbidden();
        $this->actingAs($cashier)->get(route('sales.edit', $mine))->assertForbidden();
        $this->actingAs($cashier)->put(route('sales.update', $mine), [])->assertForbidden();
    }

    public function test_a_cashier_sale_stays_on_today_and_texts_the_admin_once(): void
    {
        Http::fake();

        app(SettingsRepository::class)->setMany([
            'sms_api_key' => 'test-key',
            'sms_admin_phone' => '0244000000',
            'sms_sender' => 'ProdeskPOS',
        ]);
        app(\App\Services\SmsWalletService::class)->addCredits(30);

        $cashier = User::query()->where('email', 'cashier@zentopos.test')->first();
        $product = Product::query()->where('sku', 'ACC-CABLE')->first();
        $payload = [
            'items_json' => json_encode([[
                'product_id' => $product->id,
                'qty' => 1,
                'unit_price' => 35,
                'discount' => 0,
            ]]),
            'payment_method' => 'cash',
            'tendered' => 35,
            'client_ref' => 'till-1',
            'sold_at' => now()->subDay()->toIso8601String(),
        ];

        $this->actingAs($cashier)->post(route('pos.checkout'), $payload)->assertRedirect();

        $sale = Sale::query()->where('client_ref', 'till-1')->first();
        $this->assertNotNull($sale);
        $this->assertTrue($sale->sold_at->timezone('Africa/Accra')->isSameDay(now('Africa/Accra')));

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($sale) {
            return $request->url() === 'https://sms.arkesel.com/api/v2/sms/send'
                && $request->hasHeader('api-key', 'test-key')
                && ($request['recipients'][0] ?? null) === '233244000000'
                && ($request['sender'] ?? null) === 'ProdeskPOS'
                && str_contains((string) $request['message'], $sale->receipt_no);
        });

        $this->actingAs($cashier)
            ->post(route('pos.checkout'), $payload, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('receipt_no', $sale->receipt_no);

        $this->assertSame(1, Sale::query()->where('client_ref', 'till-1')->count());
    }

    public function test_a_sale_without_sms_settings_still_completes(): void
    {
        Http::fake();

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

        Http::assertNothingSent();
    }

    public function test_a_blank_api_key_keeps_the_saved_key_off_the_page(): void
    {
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();
        $payload = [
            'business_name' => '1 Baron Phones',
            'currency_code' => 'GHS',
            'currency_symbol' => 'GH₵',
            'tax_rate' => 0,
            'receipt_paper' => '80mm',
            'payment_methods' => ['cash', 'momo'],
            'sms_admin_phone' => '0244000000',
            'sms_sender' => 'Baron',
            'sms_api_key' => 'secret-key',
        ];

        $this->actingAs($owner)->put(route('settings.update'), $payload)->assertRedirect();
        $this->assertSame('secret-key', setting('sms_api_key'));

        $payload['sms_api_key'] = '';
        $this->actingAs($owner)->put(route('settings.update'), $payload)->assertRedirect();
        $this->assertSame('secret-key', setting('sms_api_key'));
        $this->assertSame('0244000000', setting('sms_admin_phone'));

        $this->actingAs($owner)->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Sale texts (Arkesel)')
            ->assertDontSee('secret-key');
    }
}
