<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CustomerAuthService;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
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

    public function test_register_with_phone_and_password_then_sign_in_again(): void
    {
        $this->get('/register')->assertOk()->assertSee('Бүртгүүлэх')->assertDontSee('Google-ээр бүртгүүлэх');
        $this->post('/register', ['name' => 'Сараа', 'phone' => '9911 2233', 'password' => '739164', 'password_confirmation' => '739164'])->assertRedirect('/account');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['+97699112233', 'Сараа'], [$user->phone, $user->name]);
        $this->assertNotSame('739164', $user->getRawOriginal('password'));

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', ['phone' => '99112233', 'password' => '739164'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
        $this->get('/login')->assertRedirect('/account');
    }

    public function test_registration_rejects_weak_mismatched_and_taken_numbers(): void
    {
        User::factory()->create(['phone' => '+97699112233']);
        $base = ['name' => 'A', 'phone' => '88112233', 'password' => '739164', 'password_confirmation' => '739164'];
        $this->post('/register', [...$base, 'password' => '12345', 'password_confirmation' => '12345'])->assertSessionHasErrors('password');
        $this->post('/register', [...$base, 'password_confirmation' => '739165'])->assertSessionHasErrors('password');
        foreach (['123456', '111111', '654321', '121212', '456456'] as $weak) {
            $this->post('/register', [...$base, 'password' => $weak, 'password_confirmation' => $weak])->assertSessionHasErrors('password');
        }
        $this->post('/register', [...$base, 'password' => 'abcdef', 'password_confirmation' => 'abcdef'])->assertSessionHasErrors('password');
        $this->post('/register', [...$base, 'phone' => '123'])->assertSessionHasErrors('phone');
        $this->post('/register', [...$base, 'phone' => '99112233'])->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_wrong_passwords_are_rejected_uniformly_and_throttled(): void
    {
        User::factory()->create(['phone' => '+97699112233']);
        $this->post('/login', ['phone' => '88001122', 'password' => '905318'])->assertSessionHasErrors('phone');
        $this->assertSame(CustomerAuthService::LOGIN_FAILED, session('errors')->first('phone'));
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['phone' => '99112233', 'password' => '000001'])->assertSessionHasErrors('phone');
        }
        // Locked for this number even with the right password, until the minute passes.
        $this->post('/login', ['phone' => '99112233', 'password' => '482915'])->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['phone' => '99112233', 'password' => '482915'])->assertRedirect('/account');
    }

    public function test_checkout_asks_guests_to_sign_in_and_returns_there_afterwards(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee('Захиалахын өмнө нэвтэрнэ үү');
        $this->get('/checkout')->assertRedirect('/login');
        $this->post('/checkout', [])->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Захиалга хийхийн тулд нэвтэрнэ үү');
        User::factory()->create(['phone' => '+97699112233']);
        $this->post('/login', ['phone' => '99112233', 'password' => '482915'])->assertRedirect('/checkout');
        $this->get('/checkout')->assertOk();
        $this->assertSame(1, session('cart.items.'.$product->id), 'The cart survives signing in');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_inactive_customer_cannot_sign_in(): void
    {
        User::factory()->create(['phone' => '+97699112233', 'is_active' => false]);
        $this->post('/login', ['phone' => '99112233', 'password' => '482915'])->assertSessionHasErrors('login');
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

    public function test_customer_sees_delivery_progress_that_follows_the_admin_status(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create();
        $order->forceFill(['user_id' => $user->id, 'payment_status' => 'paid', 'order_status' => 'shipped'])->save();
        $this->actingAs($user);

        $this->get('/account')->assertOk()->assertSee('Хүргэлтийн явц: Хүргэлтэд гарсан');
        $page = $this->get('/orders/'.$order->order_number.'/success')->assertOk()->assertSee('Хүргэлтийн явц');
        $this->assertMatchesRegularExpression('/<li class="current"\s+aria-current="step"\s*>.*?Хүргэлтэд гарсан/su', $page->getContent());
        $this->assertSame(3, substr_count($page->getContent(), '<li class="done"'));

        $order->forceFill(['order_status' => 'delivered'])->save();
        $this->get('/orders/'.$order->order_number.'/success')->assertSee('Хүргэлтийн явц: Хүргэгдсэн');
        $order->forceFill(['order_status' => 'cancelled'])->save();
        $this->get('/account')->assertSee('Захиалга цуцлагдсан');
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
