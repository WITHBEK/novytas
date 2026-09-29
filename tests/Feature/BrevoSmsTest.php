<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Models\OtpCode;
use App\Services\Sms\BrevoSmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrevoSmsTest extends TestCase
{
    private const URL = 'https://api.brevo.com/v3/transactionalSMS/send';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms.driver' => 'brevo', 'services.sms.brevo.key' => 'test-brevo-key', 'services.sms.brevo.sender' => 'NOVYTAS']);
    }

    public function test_login_code_is_sent_through_brevo_as_one_unicode_sms(): void
    {
        Http::fake([self::URL => Http::response(['messageId' => 1511882900100020], 201)]);
        $this->assertInstanceOf(BrevoSmsSender::class, app(SmsSender::class));
        $this->post('/login/phone', ['phone' => '9911 2233'])->assertRedirect('/login/verify');

        Http::assertSent(function (Request $request) {
            preg_match('/(\d{6})/', $request['content'], $code);

            return $request->url() === self::URL && $request->method() === 'POST'
                && $request->hasHeader('api-key', 'test-brevo-key')
                && $request['recipient'] === '97699112233' && $request['sender'] === 'NOVYTAS'
                && $request['type'] === 'transactional' && $request['unicodeEnabled'] === true
                && mb_strlen($request['content']) <= 70 && isset($code[1]);
        });
        $this->assertSame(1, OtpCode::count());
        $this->get('/login/verify')->assertOk()->assertDontSee('Туршилтын горим');
    }

    public function test_failed_delivery_shows_an_error_and_leaves_no_usable_code(): void
    {
        Http::fake([self::URL => Http::response(['code' => 'not_enough_credits', 'message' => 'secret detail'], 402)]);
        $this->post('/login/phone', ['phone' => '99112233'])->assertSessionHasErrors('phone');
        $this->assertSame(0, OtpCode::count());
        $this->assertNull(session('login.phone'));
    }

    public function test_phone_sign_in_is_offered_in_production_with_a_brevo_key(): void
    {
        $this->app->instance('env', 'production');
        $this->get('/login')->assertOk()->assertSee('Код авах');
    }

    public function test_phone_sign_in_is_hidden_in_production_without_a_brevo_key(): void
    {
        config(['services.sms.brevo.key' => null]);
        $this->app->instance('env', 'production');
        $this->get('/login')->assertOk()->assertDontSee('Код авах');
    }
}
