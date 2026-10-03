<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\QPayGateway;
use App\Services\PaymentService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakeQPayGateway;
use Tests\TestCase;

class QPayIntegrationTest extends TestCase
{
    private const BASE = 'https://merchant-sandbox.qpay.mn';

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aXioAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.driver' => 'qpay', 'payments.qpay.environment' => 'sandbox',
            'payments.qpay.base_url' => self::BASE, 'payments.qpay.client_id' => 'test-client',
            'payments.qpay.client_secret' => 'test-secret', 'payments.qpay.invoice_code' => 'TEST_INVOICE',
            'payments.qpay.callback_url' => 'https://novytasllc.com/payments/qpay/callback']);
        Cache::flush();
        Http::preventStrayRequests();
    }

    private function invoiceResponse(array $overrides = []): array
    {
        return array_replace(['invoice_id' => 'invoice-123', 'qr_text' => 'official-qpay-qr', 'qr_image' => self::PNG,
            'urls' => [['name' => 'Test Bank', 'description' => 'Банкны апп', 'logo' => 'https://qpay.mn/logo.png', 'link' => 'testbank://q?data=123']],
            'access_token' => 'must-not-persist', 'client_secret' => 'must-not-persist', 'refresh_token' => 'must-not-persist'], $overrides);
    }

    private function fakeProvider(array $detail = [], array $check = ['count' => 1, 'rows' => [['payment_id' => 'payment-123']]]): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'test-access-token', 'expires_in' => now()->timestamp + 3600, 'refresh_token' => 'test-refresh-token']),
            self::BASE.'/v2/invoice' => Http::response($this->invoiceResponse()),
            self::BASE.'/v2/payment/check' => Http::response($check),
            self::BASE.'/v2/payment/payment-123' => Http::response(array_replace([
                'payment_id' => 'payment-123', 'object_type' => 'INVOICE', 'object_id' => 'invoice-123',
                'payment_status' => 'PAID', 'payment_amount' => '20000.00', 'payment_currency' => 'MNT',
            ], $detail)),
        ]);
    }

    private function order(): array
    {
        $product = Product::factory()->create(['price' => 10000, 'stock_quantity' => 5]);
        $order = Order::factory()->create(['subtotal' => 20000, 'delivery_fee' => 0, 'total' => 20000]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10000, 'subtotal' => 20000]);

        return [$order, $product];
    }

    private function callbackUrl(Order $order): string
    {
        return '/payments/qpay/callback?'.http_build_query(['order' => $order->order_number,
            'reference' => app(QPayGateway::class)->callbackReference($order)]);
    }

    private function unavailable(callable $action): void
    {
        try {
            $action();
            $this->fail('Expected safe provider failure');
        } catch (PaymentUnavailableException $exception) {
            $this->assertStringNotContainsString('test-secret', $exception->getMessage());
        }
    }

    public function test_driver_binding_and_official_invoice_contract_and_normalization(): void
    {
        $this->fakeProvider();
        [$order] = $this->order();
        $this->assertInstanceOf(QPayGateway::class, app(PaymentGateway::class));
        $payment = app(PaymentService::class)->invoice($order);
        $again = app(PaymentService::class)->invoice($order);
        $this->assertSame($payment->id, $again->id);
        Http::assertSent(fn (Request $request) => $request->url() === self::BASE.'/v2/auth/token'
            && $request->method() === 'POST' && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-client:test-secret')));
        Http::assertSent(function (Request $request) use ($order): bool {
            if ($request->url() !== self::BASE.'/v2/invoice') {
                return false;
            }
            parse_str(parse_url($request['callback_url'], PHP_URL_QUERY), $query);

            return $request->hasHeader('Authorization', 'Bearer test-access-token')
                && $request['amount'] === 20000 && $request['sender_invoice_no'] === $order->order_number
                && $request['invoice_code'] === 'TEST_INVOICE' && $request['allow_partial'] === false
                && $query['order'] === $order->order_number && $query['reference'] === app(QPayGateway::class)->callbackReference($order);
        });
        Http::assertSentCount(2);
        $this->assertSame('invoice-123', $payment->invoice_id);
        $this->assertSame('qpay', $payment->provider);
        $this->assertSame('data:image/png;base64,'.self::PNG, $payment->metadata['invoice']['qr_image']);
        $this->assertSame('testbank://q?data=123', $payment->metadata['invoice']['deeplinks'][0]['link']);
        $this->assertStringNotContainsString('must-not-persist', json_encode($payment->getAttributes()));
        config(['payments.driver' => 'fake']);
        $this->assertInstanceOf(FakeQPayGateway::class, app(PaymentGateway::class));
    }

    public function test_token_cached_and_reauthenticated_before_timestamp_expiry(): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::sequence()
                ->push(['access_token' => 'first', 'expires_in' => now()->timestamp + 120])
                ->push(['access_token' => 'second', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::response($this->invoiceResponse()),
        ]);
        [$order] = $this->order();
        $gateway = app(QPayGateway::class);
        $gateway->createInvoice($order);
        $gateway->createInvoice($order);
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/auth/token')));
        $this->travel(61)->seconds();
        $gateway->createInvoice($order);
        $this->assertCount(2, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/auth/token')));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/invoice') && $r->hasHeader('Authorization', 'Bearer second'));
    }

    #[DataProvider('unauthorizedStatuses')]
    public function test_invalid_token_retries_only_once(int $status): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'token', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::sequence()->push([], $status)->push($this->invoiceResponse()),
        ]);
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        Http::assertSentCount(4);
        $this->assertSame('pending', Payment::sole()->status);
    }

    public static function unauthorizedStatuses(): array
    {
        return [[401], [403]];
    }

    public function test_permanent_unauthorized_stops_after_one_retry(): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'token', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::response([], 401),
        ]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Http::assertSentCount(4);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_callback_payload_is_not_proof_of_payment(): void
    {
        $this->fakeProvider(check: ['count' => 0, 'rows' => []]);
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order), ['status' => 'PAID', 'amount' => 20000, 'payment_id' => 'forged', 'access_token' => 'untrusted-secret'])->assertOk();
        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/v2/payment/check' && $r->method() === 'POST'
            && $r['object_type'] === 'INVOICE' && $r['object_id'] === 'invoice-123'
            && $r['offset'] === ['page_number' => 1, 'page_limit' => 100]);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_check_command_proves_the_keys_without_leaving_data(): void
    {
        Http::swap(new Factory);
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'test-access-token', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::response($this->invoiceResponse()),
            self::BASE.'/v2/payment/check' => Http::response(['count' => 0, 'rows' => []]),
            self::BASE.'/v2/invoice/invoice-123' => Http::response('', 200),
        ]);
        $this->artisan('qpay:check')->expectsOutputToContain('Туршилтын нэхэмжлэх цуцлагдлаа')->doesntExpectOutputToContain('test-secret')->assertSuccessful();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_check_command_explains_wrong_keys(): void
    {
        Http::swap(new Factory);
        Http::fake([self::BASE.'/v2/auth/token' => Http::response(['message' => 'nope'], 401)]);
        $this->artisan('qpay:check')->expectsOutputToContain('Client ID эсвэл нууц үг буруу')->assertFailed();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_one_tugrik_orders_get_an_invoice(): void
    {
        $this->fakeProvider();
        $product = Product::factory()->create(['price' => 1, 'stock_quantity' => 5]);
        $order = Order::factory()->create(['subtotal' => 1, 'delivery_fee' => 0, 'total' => 1]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1, 'subtotal' => 1]);
        app(PaymentService::class)->invoice($order);
        $this->assertSame('invoice-123', Payment::sole()->invoice_id);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/v2/invoice') && $r['amount'] === 1);
    }

    public function test_numeric_payment_ids_are_accepted(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'test-access-token', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::response($this->invoiceResponse()),
            self::BASE.'/v2/payment/check' => Http::response(['count' => 1, 'rows' => [['payment_id' => 593744473]]]),
            self::BASE.'/v2/payment/593744473' => Http::response(['payment_id' => 593744473, 'object_type' => 'INVOICE', 'object_id' => 'invoice-123',
                'payment_status' => 'PAID', 'payment_amount' => '20000.00', 'payment_currency' => 'MNT']),
        ]);
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order))->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('593744473', Payment::sole()->payment_id);
    }

    public function test_get_callback_is_verified_like_post(): void
    {
        $this->fakeProvider();
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        // QPay may notify with GET; the query reference is checked and the payment is re-verified via the API.
        $this->getJson($this->callbackUrl($order))->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->getJson('/payments/qpay/callback?order='.$order->order_number.'&reference='.str_repeat('a', 64))->assertNotFound();
    }

    public function test_verified_callback_and_repeated_manual_checks_finalize_exactly_once(): void
    {
        $this->fakeProvider();
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order))->assertOk();
        $paidAt = $order->fresh()->paid_at->toISOString();
        $this->postJson($this->callbackUrl($order))->assertOk();
        app(PaymentService::class)->verifyAndFinalize($order);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->order_status->value);
        $this->assertSame('payment-123', Payment::sole()->payment_id);
        $this->assertNotNull(Payment::sole()->verified_at);
        $this->assertSame($paidAt, $order->fresh()->paid_at->toISOString());
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('payments', 1);
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/payment/check')));
    }

    #[DataProvider('invalidTransactions')]
    public function test_invalid_transaction_never_decrements_stock(array $detail, int $status): void
    {
        $this->fakeProvider($detail);
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order))->assertStatus($status);
        $this->assertNotSame('paid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull(Payment::sole()->paid_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public static function invalidTransactions(): array
    {
        return [
            'underpaid' => [['payment_amount' => '19999.00'], 200],
            'overpaid' => [['payment_amount' => '20001.00'], 200],
            'fractional' => [['payment_amount' => '20000.01'], 200],
            'wrong currency' => [['payment_currency' => 'USD'], 200],
            'wrong invoice' => [['object_id' => 'other-invoice'], 503],
            'wrong id' => [['payment_id' => 'other-payment'], 503],
            'not paid' => [['payment_status' => 'FAILED'], 200],
            'malformed status' => [['payment_status' => null], 503],
        ];
    }

    public function test_local_amount_mismatch_and_stock_shortage_require_review(): void
    {
        $this->fakeProvider();
        [$order, $product] = $this->order();
        $payment = app(PaymentService::class)->invoice($order);
        $payment->forceFill(['amount' => 1])->save();
        $this->postJson($this->callbackUrl($order))->assertOk();
        $this->assertSame('verification_mismatch', Payment::sole()->metadata['failure_reason']);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_insufficient_stock_never_partially_finalizes_and_flags_paid_order(): void
    {
        $this->fakeProvider();
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        $product->update(['stock_quantity' => 1]);
        $this->postJson($this->callbackUrl($order))->assertOk();
        $this->postJson($this->callbackUrl($order))->assertOk();
        // Money was verified, so it is recorded as paid; staff must restock or refund.
        $this->assertSame('paid', Payment::sole()->status);
        $this->assertSame('stock_shortage', $order->fresh()->attention_reason);
        $this->assertSame('pending', $order->fresh()->order_status->value);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_checkout_ignores_frontend_prices_and_payment_page_is_private(): void
    {
        $this->fakeProvider();
        config(['shop.delivery_fee' => 0]);
        $product = Product::factory()->create(['price' => 10000, 'stock_quantity' => 5]);
        $this->actingAs(User::factory()->create());
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->get('/checkout')->assertOk();
        $data = ['customer_name' => 'Test', 'phone' => '99112233', 'delivery_address' => 'Test address',
            'checkout_token' => session('checkout.token'), 'amount' => 1, 'price' => 1, 'total_amount' => 1];
        $this->post('/checkout', $data)->assertRedirect();
        $this->post('/checkout', $data)->assertRedirect();
        $order = Order::sole();
        $this->assertSame(20000, $order->total_amount);
        $this->get('/payment/'.$order->order_number)->assertOk()->assertSee('data:image/png;base64,', false)
            ->assertSee('testbank://q?data=123', false)->assertDontSee('must-not-persist')->assertDontSee('test-secret')->assertDontSee('test-access-token');
        $this->flushSession();
        $this->actingAs(User::factory()->create());
        $this->get('/payment/'.$order->order_number)->assertNotFound();
        $this->get('/payment/'.$order->id)->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_csrf_exclusion_is_exact_and_callback_needs_no_guest_session(): void
    {
        $this->fakeProvider(check: ['count' => 0, 'rows' => []]);
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->app->instance('env', 'local');
        Route::middleware('web')->post('/payments/qpay/callback-extra', fn () => response('ok'));
        $this->postJson($this->callbackUrl($order))->assertOk();
        $this->post('/checkout')->assertStatus(419);
        $this->post('/payment/'.$order->order_number.'/check')->assertStatus(419);
        $this->post('/payment/'.$order->order_number.'/retry')->assertStatus(419);
        $this->post('/payments/qpay/callback-extra')->assertStatus(419);
    }

    public function test_callback_reference_cannot_be_guessed_or_replaced_by_body_fields(): void
    {
        $this->fakeProvider();
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson('/payments/qpay/callback', ['order' => $order->order_number, 'reference' => app(QPayGateway::class)->callbackReference($order)])->assertNotFound();
        $this->postJson('/payments/qpay/callback?order='.$order->order_number.'&reference='.str_repeat('0', 64))->assertNotFound();
        Http::assertSentCount(2);
    }

    #[DataProvider('invoiceFailures')]
    public function test_invoice_failures_remain_pending_and_do_not_blindly_retry(mixed $body, int $status): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'token', 'expires_in' => now()->timestamp + 3600]),
            self::BASE.'/v2/invoice' => Http::response($body, $status),
        ]);
        [$order, $product] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Http::assertSentCount(2);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame('unknown', Payment::sole()->metadata['invoice_state']);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('payments', 1);
    }

    public static function invoiceFailures(): array
    {
        return [['not json', 200], [[], 200], [['invoice_id' => 'id'], 200], [[], 422], [[], 500]];
    }

    public function test_invoice_timeout_is_durable_and_not_retried(): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'token']),
            self::BASE.'/v2/invoice' => Http::failedConnection(),
        ]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        $this->assertSame('unknown', Payment::sole()->metadata['invoice_state']);
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_auth_failure_can_retry_same_record_after_configuration_fixed(): void
    {
        Http::fake([self::BASE.'/v2/auth/token' => Http::response(['message' => 'test-secret'], 401)]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        $this->assertSame('retryable', Payment::sole()->metadata['invoice_state']);
        $id = Payment::sole()->id;
        $this->fakeProvider();
        app(PaymentService::class)->invoice($order);
        $this->assertSame($id, Payment::sole()->id);
        $this->assertSame('pending', Payment::sole()->status);
    }

    public function test_missing_configuration_makes_no_http_calls_and_logs_no_secrets(): void
    {
        Log::spy();
        Http::fake();
        config(['payments.qpay.client_id' => '', 'payments.qpay.client_secret' => '']);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->with('QPay service unavailable', ['reason' => 'configuration_error', 'missing_config_keys' => ['client_id', 'client_secret']]);
    }

    public function test_untrusted_provider_errors_and_callback_body_are_not_logged(): void
    {
        Log::spy();
        Http::fake([self::BASE.'/v2/auth/token' => Http::response(['message' => 'test-secret test-access-token', 'access_token' => 'test-access-token'], 500)]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            $encoded = json_encode([$message, $context]);
            $this->assertStringNotContainsString('test-secret', $encoded);
            $this->assertStringNotContainsString('test-access-token', $encoded);

            return $context['http_status'] === 500 && $context['provider_code'] === 'UNCLASSIFIED';
        });
    }

    public function test_unsafe_deeplinks_and_optional_fields_are_normalized(): void
    {
        Http::fake([
            self::BASE.'/v2/auth/token' => Http::response(['access_token' => 'token']),
            self::BASE.'/v2/invoice' => Http::response($this->invoiceResponse(['qr_image' => '<svg onload=alert(1)>', 'urls' => [
                ['link' => 'javascript://alert(1)'], ['link' => 'data://evil'], ['link' => 'file:///etc/passwd'],
                ['link' => 'testbank://pay', 'logo' => 'javascript:evil'],
            ]])),
        ]);
        [$order] = $this->order();
        $invoice = app(PaymentService::class)->invoice($order)->metadata['invoice'];
        $this->assertNull($invoice['qr_image']);
        $this->assertCount(1, $invoice['deeplinks']);
        $this->assertNull($invoice['deeplinks'][0]['logo']);
        $this->assertSame('Банкны апп', $invoice['deeplinks'][0]['name']);
    }

    public function test_payment_check_failure_leaves_payment_pending_for_next_callback(): void
    {
        $this->fakeProvider(check: ['count' => 1, 'rows' => []]);
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order))->assertStatus(503);
        $this->assertSame('pending', Payment::sole()->status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->fakeProvider();
        $this->postJson($this->callbackUrl($order))->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    #[DataProvider('checkFailures')]
    public function test_provider_check_http_and_transport_failures_are_safe(string $failure): void
    {
        $this->fakeProvider();
        [$order, $product] = $this->order();
        app(PaymentService::class)->invoice($order);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([self::BASE.'/v2/payment/check' => match ($failure) {
            'timeout' => Http::failedConnection(),
            'json' => Http::response('invalid json'),
            default => Http::response([], (int) $failure),
        }]);
        $this->postJson($this->callbackUrl($order))->assertStatus(503);
        $this->assertSame('pending', Payment::sole()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public static function checkFailures(): array
    {
        return [['timeout'], ['json'], ['422'], ['500']];
    }

    #[DataProvider('badAuthResponses')]
    public function test_malformed_auth_is_safe_and_never_sends_invoice(mixed $response): void
    {
        Http::fake([self::BASE.'/v2/auth/token' => Http::response($response)]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Http::assertSentCount(1);
        $this->assertSame('retryable', Payment::sole()->metadata['invoice_state']);
    }

    public static function badAuthResponses(): array
    {
        return [['not json'], [[]], [['access_token' => 'token', 'expires_in' => 100]],
            [['access_token' => "unsafe\r\nheader"]]];
    }

    public function test_auth_timeout_is_safe_to_retry(): void
    {
        Http::fake([self::BASE.'/v2/auth/token' => Http::failedConnection()]);
        [$order] = $this->order();
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        $this->assertSame('retryable', Payment::sole()->metadata['invoice_state']);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_in_flight_invoice_prevents_second_remote_creation(): void
    {
        $this->fakeProvider();
        [$order] = $this->order();
        Payment::factory()->create(['order_id' => $order->id, 'provider' => 'qpay', 'invoice_id' => null,
            'status' => 'creating', 'metadata' => ['invoice_state' => 'creating']]);
        $this->unavailable(fn () => app(PaymentService::class)->invoice($order));
        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_invoice_cancellation_uses_official_endpoint_without_marking_paid(): void
    {
        $this->fakeProvider();
        [$order] = $this->order();
        $payment = app(PaymentService::class)->invoice($order);
        Http::fake([self::BASE.'/v2/invoice/invoice-123' => Http::response('', 204)]);
        app(QPayGateway::class)->cancelInvoice($payment);
        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/v2/invoice/invoice-123'
            && $r->method() === 'DELETE' && $r->hasHeader('Authorization', 'Bearer test-access-token'));
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_real_manual_check_uses_shared_verification_and_is_rate_limited(): void
    {
        $this->fakeProvider(check: ['count' => 0, 'rows' => []]);
        [$order] = $this->order();
        $order->forceFill(['guest_token_hash' => hash('sha256', 'owner-token')])->save();
        app(PaymentService::class)->invoice($order);
        $this->withSession(['guest.order_token' => 'owner-token']);
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->post('/payment/'.$order->order_number.'/check')->assertRedirect();
        }
        $this->post('/payment/'.$order->order_number.'/check')->assertStatus(429);
        $this->assertCount(30, Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/payment/check')));
    }

    public function test_callback_does_not_log_untrusted_payload_or_reference(): void
    {
        $this->fakeProvider(check: ['count' => 0, 'rows' => []]);
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        Log::spy();
        $this->postJson($this->callbackUrl($order), ['client_secret' => 'untrusted-body', 'access_token' => 'untrusted-token'])->assertOk();
        Log::shouldHaveReceived('info')->once()->with('QPay callback received', [
            'order_number' => $order->order_number, 'invoice_id' => 'invoice-123', 'method' => 'POST',
        ]);
    }

    public function test_admin_sees_provider_ids_but_not_tokens_or_manual_mark_paid(): void
    {
        $this->fakeProvider();
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        $this->postJson($this->callbackUrl($order))->assertOk();
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')->get('/admin/payments?provider=qpay')->assertOk()
            ->assertSee('qpay')->assertSee('invoice-123')->assertSee('payment-123')
            ->assertDontSee('test-secret')->assertDontSee('test-access-token')->assertDontSee('Mark paid');
    }

    public function test_production_environment_uses_production_host(): void
    {
        config(['payments.qpay.environment' => 'production', 'payments.qpay.base_url' => 'https://merchant.qpay.mn']);
        Http::fake([
            'https://merchant.qpay.mn/v2/auth/token' => Http::response(['access_token' => 'prod-test-token']),
            'https://merchant.qpay.mn/v2/invoice' => Http::response($this->invoiceResponse()),
        ]);
        [$order] = $this->order();
        app(PaymentService::class)->invoice($order);
        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sandbox'));
    }
}
