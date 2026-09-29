<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\Product;
use App\Models\User;
use App\Services\Sms\LogSmsSender;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    private object $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new class implements SmsSender
        {
            public array $sent = [];

            public function delivers(): bool
            {
                return true;
            }

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };
        $this->app->instance(SmsSender::class, $this->sms);
    }

    private function requestCode(string $phone = '9911 2233'): string
    {
        $this->post('/login/phone', ['phone' => $phone])->assertRedirect('/login/verify');
        preg_match('/(\d{6})/', end($this->sms->sent)[1], $match);

        return $match[1];
    }

    private function googleReturns(array $raw): void
    {
        $user = (new GoogleUser)->setRaw($raw)->map(['id' => $raw['sub'], 'name' => $raw['name'] ?? null, 'email' => $raw['email'] ?? null, 'avatar' => $raw['picture'] ?? null]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('scopes')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
    }

    public function test_phone_code_signs_in_and_creates_a_verified_customer(): void
    {
        $this->get('/login')->assertOk()->assertSee('Код авах');
        $code = $this->requestCode();
        $this->assertSame('+97699112233', $this->sms->sent[0][0]);
        $this->assertNotSame($code, OtpCode::sole()->code_hash);
        $this->get('/login/verify')->assertOk()->assertSee('+976 9911 2233');
        $this->post('/login/verify', ['code' => $code])->assertRedirect('/account');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('+97699112233', $user->phone);
        $this->assertNotNull($user->phone_verified_at);
        $this->get('/account')->assertOk()->assertSee('Миний захиалгууд')->assertSee('+976 9911 2233');
        // The code is single use.
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->withSession(['login.phone' => '+97699112233'])->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_wrong_expired_and_repeated_codes_are_rejected(): void
    {
        $code = $this->requestCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $code = $this->requestCode();
        $this->travel(6)->minutes();
        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_requests_are_throttled_per_phone(): void
    {
        $this->requestCode();
        $this->post('/login/phone', ['phone' => '99112233'])->assertSessionHasErrors('phone');
        $this->assertCount(1, $this->sms->sent);
        $this->travel(61)->seconds();
        $this->requestCode();
        $this->travel(61)->seconds();
        $this->requestCode();
        $this->travel(61)->seconds();
        $this->post('/login/phone', ['phone' => '99112233'])->assertSessionHasErrors('phone');
        $this->assertCount(3, $this->sms->sent);
        $this->post('/login/phone', ['phone' => '123'])->assertSessionHasErrors('phone');
    }

    public function test_phone_sign_in_is_hidden_in_production_without_an_sms_provider(): void
    {
        $this->app->forgetInstance(SmsSender::class);
        $this->app->bind(SmsSender::class, fn () => new LogSmsSender);
        $this->app->instance('env', 'production');
        $this->get('/login')->assertOk()->assertDontSee('Код авах')->assertSee('түр ажиллахгүй');
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/login/phone', ['phone' => '99112233'])->assertNotFound();
    }

    public function test_inactive_customer_cannot_sign_in(): void
    {
        User::factory()->create(['phone' => '+97699112233', 'is_active' => false]);
        $code = $this->requestCode();
        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_google_sign_in_creates_then_reuses_the_account(): void
    {
        $this->get('/login')->assertDontSee('Google-ээр нэвтрэх');
        $this->googleReturns(['sub' => '1001', 'name' => 'Бат Болд', 'email' => 'Bat@Example.com', 'email_verified' => true, 'picture' => 'https://example.com/a.png']);
        $this->get('/login')->assertSee('Google-ээр нэвтрэх');
        $this->get('/auth/google/callback?code=x&state=y')->assertRedirect('/account');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['1001', 'bat@example.com', 'Бат Болд'], [$user->google_id, $user->email, $user->name]);
        $this->assertNull($user->phone);
        $this->post('/logout');
        $this->get('/auth/google/callback?code=x&state=y')->assertRedirect('/account');
        $this->assertDatabaseCount('users', 1);
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/account');
    }

    public function test_unverified_google_email_never_takes_over_an_account(): void
    {
        $existing = User::factory()->create(['email' => 'victim@example.com']);
        $this->googleReturns(['sub' => '2002', 'name' => 'Attacker', 'email' => 'victim@example.com', 'email_verified' => false]);
        $this->get('/auth/google/callback?code=x&state=y')->assertRedirect('/account');
        $this->assertNotSame($existing->id, auth()->id());
        $this->assertNull($existing->fresh()->google_id);
    }

    public function test_signed_in_customer_links_phone_but_not_one_owned_by_someone_else(): void
    {
        User::factory()->create(['phone' => '+97688001122']);
        $google = User::factory()->google()->create();
        $this->actingAs($google);
        $this->get('/login?link=1')->assertOk()->assertSee('Утасны дугаараа холбох');
        $code = $this->requestCode('88001122');
        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($google->fresh()->phone);
        $this->travel(61)->seconds();
        $code = $this->requestCode('95556677');
        $this->post('/login/verify', ['code' => $code])->assertRedirect('/account');
        $this->assertSame('+97695556677', $google->fresh()->phone);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_orders_belong_to_the_customer_and_checkout_is_prefilled(): void
    {
        $user = User::factory()->create(['name' => 'Сараа', 'phone' => '+97699887766']);
        $product = Product::factory()->create(['price' => 10000, 'stock_quantity' => 5]);
        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $this->get('/checkout')->assertOk()->assertSee('value="Сараа"', false)->assertSee('+97699887766')->assertDontSee('Нэвтэрвэл');
        $this->post('/checkout', ['customer_name' => 'Сараа', 'phone' => '99887766', 'delivery_address' => 'СБД 1-р хороо', 'checkout_token' => session('checkout.token')])->assertRedirect();
        $order = Order::sole();
        $this->assertSame($user->id, $order->user_id);
        $this->get('/account')->assertOk()->assertSee($order->order_number);

        // The owner opens the order from another browser; nobody else can.
        $this->flushSession();
        $this->actingAs($user)->get('/payment/'.$order->order_number)->assertOk();
        $this->actingAs(User::factory()->create())->get('/payment/'.$order->order_number)->assertNotFound();

        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $this->get('/checkout')->assertSee('СБД 1-р хороо');
    }

    public function test_account_requires_sign_in_and_updates_the_name(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/account', ['name' => 'Шинэ нэр'])->assertRedirect('/account');
        $this->assertSame('Шинэ нэр', $user->fresh()->name);
        $this->patch('/account', ['name' => '', 'phone' => '+97611111111'])->assertSessionHasErrors('name');
        $this->patch('/account', ['name' => 'X', 'phone' => '+97611111111', 'google_id' => 'x']);
        $this->assertNotSame('+97611111111', $user->fresh()->phone);
        $this->assertNull($user->fresh()->google_id);
    }
}
