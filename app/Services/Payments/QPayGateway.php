<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Merchant V2: https://developer.qpay.mn/mn/docs/merchant?version=2.0.0 */
class QPayGateway implements PaymentGateway
{
    public function provider(): string
    {
        return 'qpay';
    }

    public function canReplaceInvoice(): bool
    {
        return false;
    }

    public function createInvoice(Order $order): array
    {
        $this->configured();
        if (! $order->exists || ! $order->items()->exists() || $order->total_amount < 10) {
            $this->unavailable('invalid_order', safeToRetry: true);
        }
        $callback = config('payments.qpay.callback_url');
        $callback .= (str_contains($callback, '?') ? '&' : '?').http_build_query([
            'order' => $order->order_number, 'reference' => $this->callbackReference($order),
        ]);
        $data = $this->request('POST', '/v2/invoice', [
            'invoice_code' => config('payments.qpay.invoice_code'),
            'sender_invoice_no' => $order->order_number,
            'invoice_receiver_code' => $order->order_number,
            'invoice_description' => 'NOVYTAS '.$order->order_number,
            'amount' => $order->total_amount,
            'allow_partial' => false, 'allow_exceed' => false,
            'callback_url' => $callback,
        ], ['order_number' => $order->order_number]);

        if (! $this->identifier($data['invoice_id'] ?? null) || ! is_string($data['qr_text'] ?? null) || $data['qr_text'] === '') {
            $this->unavailable('malformed_invoice', ['order_number' => $order->order_number]);
        }
        $deeplinks = [];
        foreach (is_array($data['urls'] ?? null) ? $data['urls'] : [] as $bank) {
            if (! is_array($bank) || ! $this->safeLink($bank['link'] ?? null)) {
                continue;
            }
            $deeplinks[] = [
                'name' => is_string($bank['name'] ?? null) ? mb_substr($bank['name'], 0, 100) : 'Банкны апп',
                'description' => is_string($bank['description'] ?? null) ? mb_substr($bank['description'], 0, 200) : null,
                'logo' => $this->safeHttps($bank['logo'] ?? null) ? $bank['logo'] : null,
                'link' => $bank['link'],
            ];
        }
        $normalized = ['invoice_id' => $data['invoice_id'], 'qr_text' => $data['qr_text'],
            'qr_image' => $this->qrImage($data['qr_image'] ?? null), 'deeplinks' => $deeplinks, 'amount' => $order->total_amount];

        return ['invoice_id' => $data['invoice_id'], 'metadata' => ['invoice' => $normalized], 'provider_response' => $normalized];
    }

    public function callbackReference(Order $order): string
    {
        // A dedicated secret lets APP_KEY rotate without breaking callbacks for open invoices.
        $secret = (string) (config('payments.qpay.callback_secret') ?: config('app.key'));

        return hash_hmac('sha256', 'qpay-callback:'.$order->order_number, $secret);
    }

    public function checkPayment(Order $order, Payment $payment): array
    {
        if ($payment->provider !== $this->provider() || ! $this->identifier($payment->invoice_id)) {
            $this->unavailable('invalid_payment');
        }
        $context = ['order_number' => $order->order_number, 'invoice_id' => $payment->invoice_id];
        $data = $this->request('POST', '/v2/payment/check', [
            'object_type' => 'INVOICE', 'object_id' => $payment->invoice_id,
            'offset' => ['page_number' => 1, 'page_limit' => 100],
        ], $context);
        if (! is_int($data['count'] ?? null) || ! is_array($data['rows'] ?? null)
            || $data['count'] < 0 || $data['count'] > 100 || $data['count'] !== count($data['rows']) || ! array_is_list($data['rows'])) {
            $this->unavailable('malformed_payment_check', $context);
        }
        $receipt = ['status' => 'pending', 'invoice_id' => $payment->invoice_id, 'payment_id' => null,
            'order_number' => $order->order_number, 'amount' => 0, 'currency' => 'MNT'];
        $paid = [];
        foreach ($data['rows'] as $row) {
            // QPay may send payment_id as a number or a string; compare them as strings.
            $paymentId = is_array($row) && is_int($row['payment_id'] ?? null) ? (string) $row['payment_id'] : ($row['payment_id'] ?? null);
            if (! is_array($row) || ! $this->identifier($paymentId)) {
                $this->unavailable('malformed_payment_row', $context);
            }
            // The public check example has empty rows. The documented detail endpoint
            // supplies explicit invoice identity, status, amount and currency.
            $detail = $this->request('GET', '/v2/payment/'.rawurlencode($paymentId), [], $context);
            if (is_int($detail['payment_id'] ?? null)) {
                $detail['payment_id'] = (string) $detail['payment_id'];
            }
            if (($detail['payment_id'] ?? null) !== $paymentId
                || ($detail['object_type'] ?? null) !== 'INVOICE' || ($detail['object_id'] ?? null) !== $payment->invoice_id
                || ! is_string($detail['payment_status'] ?? null)) {
                $this->unavailable('payment_identity_mismatch', $context);
            }
            if ($detail['payment_status'] === 'PAID') {
                $paid[] = ['status' => 'paid', 'invoice_id' => $detail['object_id'], 'payment_id' => $detail['payment_id'],
                    'order_number' => $order->order_number, 'amount' => $this->wholeAmount($detail['payment_amount'] ?? null),
                    'currency' => $detail['payment_currency'] ?? null,
                    'transaction' => [
                        'payment_date' => is_string($detail['payment_date'] ?? null) ? $detail['payment_date'] : null,
                        'transaction_type' => is_string($detail['transaction_type'] ?? null) ? $detail['transaction_type'] : null,
                    ]];
            }
        }
        if (count($paid) > 1) {
            $this->unavailable('multiple_paid_transactions_require_review', $context);
        }

        return $paid[0] ?? $receipt;
    }

    public function cancelInvoice(Payment $payment): void
    {
        if ($payment->provider !== $this->provider() || ! $this->identifier($payment->invoice_id) || $payment->status === 'paid') {
            $this->unavailable('invalid_cancellation');
        }
        $this->request('DELETE', '/v2/invoice/'.rawurlencode($payment->invoice_id), [], ['invoice_id' => $payment->invoice_id]);
    }

    private function configured(): void
    {
        $missing = [];
        foreach (['client_id', 'client_secret', 'invoice_code', 'callback_url'] as $key) {
            if (! is_string(config('payments.qpay.'.$key)) || trim(config('payments.qpay.'.$key)) === '') {
                $missing[] = $key;
            }
        }
        $environment = config('payments.qpay.environment');
        $expected = $environment === 'production' ? 'https://merchant.qpay.mn' : 'https://merchant-sandbox.qpay.mn';
        if (config('payments.driver') !== 'qpay' || ! in_array($environment, ['sandbox', 'production'], true)
            || rtrim((string) config('payments.qpay.base_url'), '/') !== $expected || $missing !== []
            || ! $this->safeHttps(config('payments.qpay.callback_url')) || ! config('app.key')) {
            $this->unavailable('configuration_error', ['missing_config_keys' => $missing], true);
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('payments.qpay.base_url'), '/'))->acceptJson()->asJson()
            ->connectTimeout(min(5, max(1, (int) config('payments.qpay.timeout'))))
            ->timeout(max(1, (int) config('payments.qpay.timeout')))->withoutRedirecting();
    }

    private function tokenKey(): string
    {
        return 'qpay:token:'.hash('sha256', implode('|', [config('payments.qpay.base_url'),
            config('payments.qpay.client_id'), config('payments.qpay.client_secret')]));
    }

    private function authenticate(): string
    {
        $this->configured();
        $key = $this->tokenKey();
        if (is_string($cached = Cache::get($key))) {
            return $cached;
        }
        try {
            return Cache::lock($key.':lock', max(30, (int) config('payments.qpay.timeout') + 10))->block(5, function () use ($key): string {
                if (is_string($cached = Cache::get($key))) {
                    return $cached;
                }
                try {
                    $response = $this->client()->withBasicAuth(config('payments.qpay.client_id'), config('payments.qpay.client_secret'))
                        ->post('/v2/auth/token');
                } catch (ConnectionException $e) {
                    $this->unavailable('auth_connection_failure', ['error' => $this->transportError($e)], true);
                }
                $data = $this->json($response, '/v2/auth/token', [], true);
                if (! is_string($data['access_token'] ?? null) || preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D', $data['access_token']) !== 1
                    || (isset($data['expires_in']) && (! is_int($data['expires_in']) || $data['expires_in'] <= now()->timestamp))) {
                    $this->unavailable('malformed_auth', safeToRetry: true);
                }
                // Merchant V2 expires_in is an absolute Unix timestamp, not a duration.
                $ttl = max(1, ($data['expires_in'] ?? now()->timestamp + 300) - now()->timestamp - 60);
                Cache::put($key, $data['access_token'], $ttl);

                return $data['access_token'];
            });
        } catch (LockTimeoutException) {
            $this->unavailable('token_lock_timeout', safeToRetry: true);
        }
    }

    private function request(string $method, string $path, array $payload = [], array $context = []): array
    {
        $this->configured();
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $token = $this->authenticate();
            try {
                $response = $this->client()->withToken($token)->send($method, $path, $payload === [] ? [] : ['json' => $payload]);
            } catch (ConnectionException $e) {
                $this->unavailable('connection_failure', [...$context, 'endpoint' => $path, 'error' => $this->transportError($e)]);
            }
            if (in_array($response->status(), [401, 403], true)) {
                Cache::forget($this->tokenKey());
                if ($attempt === 0) {
                    continue;
                }
            }
            if ($method === 'DELETE' && $response->successful() && trim($response->body()) === '') {
                return [];
            }

            return $this->json($response, $path, $context);
        }
        $this->unavailable('authentication_failed', $context);
    }

    private function json(Response $response, string $path, array $context, bool $safeToRetry = false): array
    {
        if (! $response->successful()) {
            // Never log response bodies: provider error messages can echo credentials.
            $code = $response->json('message');
            $allowed = ['UNAUTHORIZED_ERROR', 'VALIDATION_ERROR', 'INVOICE_NOTFOUND', 'INVOICE_ALREADY_CANCELED', 'INVOICE_PAID', 'PAYMENT_NOTFOUND'];
            $this->unavailable('http_error', [...$context, 'endpoint' => $path, 'http_status' => $response->status(),
                'provider_code' => in_array($code, $allowed, true) ? $code : 'UNCLASSIFIED'], $safeToRetry);
        }
        $data = $response->json();
        if (! is_array($data)) {
            $this->unavailable('invalid_json', [...$context, 'endpoint' => $path], $safeToRetry);
        }

        return $data;
    }

    /** The cURL code and short reason only (e.g. "cURL error 28: Operation timed out"); never headers or bodies. */
    private function transportError(ConnectionException $e): string
    {
        return preg_match('/cURL error \d+: [^(]{0,80}/', $e->getMessage(), $m) ? trim($m[0]) : 'connection error';
    }

    private function wholeAmount(mixed $amount): ?int
    {
        $value = is_int($amount) || is_float($amount) || is_string($amount) ? (string) $amount : '';
        if (! preg_match('/^\d{1,15}(?:\.0{1,2})?$/D', $value)) {
            return null;
        }

        return (int) $value;
    }

    private function identifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[a-zA-Z0-9_-]{1,150}$/D', $value) === 1;
    }

    private function safeHttps(mixed $url): bool
    {
        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_PASS) && ! parse_url($url, PHP_URL_FRAGMENT);
    }

    private function safeLink(mixed $url): bool
    {
        if (! is_string($url) || strlen($url) > 8192 || preg_match('/[\x00-\x20\x7f<>"\x27]/', $url)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $this->safeHttps($url) || (preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url) === 1
            && ! in_array($scheme, ['http', 'https', 'javascript', 'data', 'file', 'vbscript', 'blob', 'ftp', 'intent'], true));
    }

    private function qrImage(mixed $image): ?string
    {
        if (! is_string($image) || strlen($image) > 2000000) {
            return null;
        }
        $bytes = base64_decode($image, true);
        if ($bytes === false || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bytes);
    }

    private function unavailable(string $reason, array $context = [], bool $safeToRetry = false): never
    {
        Log::warning('QPay service unavailable', ['reason' => $reason, ...$context]);
        throw new PaymentUnavailableException($safeToRetry);
    }
}
