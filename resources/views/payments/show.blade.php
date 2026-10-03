@extends('layouts.app')
@section('title', 'Төлбөр — NOVYTAS')
@section('content')
<div class="container payment-container">
    <x-breadcrumb :items="['Сагс'=>route('cart.index'),'Төлбөр'=>null]" />
    <section class="payment-panel">
        <span class="eyebrow">ЗАХИАЛГА {{ $order->order_number }}</span>
        <h1>Төлбөр төлөх</h1>
        <p role="status"><span class="status-badge" data-status="{{ $order->payment_status }}">Төлбөрийн төлөв: {{ \App\PaymentStatus::tryFrom($order->payment_status)?->label() ?? 'Хүлээгдэж байна' }}</span></p>
        @if(session('payment_notice'))<p role="status">{{ session('payment_notice') }}</p>@endif
        <div class="payment-amount"><x-price :amount="$order->total_amount" /></div>
        @if($payment)
            <p class="invoice-reference">Нэхэмжлэх: {{ $payment->invoice_id }}</p>
            @if($payment->status === 'pending' && $order->order_status !== \App\OrderStatus::Cancelled)
                {{-- Phones show bank apps first (a QR on the same screen cannot be scanned); computers show the QR first. --}}
                <div class="pay-methods">
                    @if(!empty($invoice['deeplinks']))
                        <section class="pay-banks" aria-labelledby="pay-banks-title">
                            <h2 id="pay-banks-title">Банкны аппаар төлөх</h2>
                            <p class="pay-hint">Утсан дээрээ суулгасан банкны аппаа сонгоно уу. Төлбөрийн мэдээлэл автоматаар бөглөгдөнө.</p>
                            <div class="qpay-banks">
                                @foreach($invoice['deeplinks'] as $bank)
                                    <a class="qpay-bank" href="{{ $bank['link'] }}" rel="noopener noreferrer" referrerpolicy="no-referrer" data-bank-link>
                                        @if($bank['logo'])<img src="{{ $bank['logo'] }}" alt="" width="36" height="36" loading="lazy" referrerpolicy="no-referrer">@endif
                                        <span>{{ $bank['name'] }}@if($bank['description'])<small>{{ $bank['description'] }}</small>@endif</span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                    @if($invoice['qr_image'] ?? null)
                        <section class="pay-qr" aria-labelledby="pay-qr-title">
                            <h2 id="pay-qr-title">QR код уншуулах</h2>
                            <p class="pay-hint">Утсан дээрх банкны аппаа (Хаан, Голомт, ХХБ, SocialPay г.м.) нээж QR уншигчаар уншуулна уу.</p>
                            {{-- Bank deeplinks only open apps installed on a phone, so computers get the QR alone. --}}
                            <p class="pay-desktop-note">Банкны аппын товчнууд утсан дээр л ажилладаг тул компьютер дээр зөвхөн QR код харагдана.</p>
                            <img class="qpay-qr" src="{{ $invoice['qr_image'] }}" alt="QPay төлбөрийн QR" width="300" height="300">
                        </section>
                    @elseif($payment->provider === 'qpay')
                        <p>QR зураг боломжгүй байна. Банкны аппын холбоосыг ашиглана уу.</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('payment.check',$order->order_number) }}" class="pay-check" data-lock-submit>@csrf
                    <button class="button button-primary">Төлбөр шалгах</button>
                    <small>Төлсөн боловч хуудас шилжихгүй байвал дарна уу.</small>
                </form>
                <p class="pay-live" role="status" data-payment-poll="{{ route('payment.status', $order->order_number) }}"><span class="pay-live-dot" aria-hidden="true"></span>Төлбөрийг автоматаар шалгаж байна. Төлсний дараа энэ хуудас өөрөө шинэчлэгдэнэ.</p>
            @endif
            @if(in_array($payment->metadata['invoice_state'] ?? null, ['creating', 'unknown'], true))
                <p role="status">Нэхэмжлэхийн төлөвийг нягталж байна. Давхар төлбөр хийхгүйгээр үйлчилгээний ажилтантай холбогдоно уу.</p>
            @endif
        @else<p>Нэхэмжлэх үүсээгүй байна. Төлбөрийн үйлчилгээ боломжтой болмогц дахин оролдоно уу.</p>@endif
        @if((!$payment || ($payment->metadata['invoice_state'] ?? null) === 'retryable' || (in_array($payment->status,['failed','expired']) && app(\App\Contracts\PaymentGateway::class)->canReplaceInvoice())) && $order->order_status !== \App\OrderStatus::Cancelled)
            <form method="POST" action="{{ route('payment.retry',$order->order_number) }}" data-lock-submit>@csrf<button class="button button-primary">Төлбөр дахин үүсгэх</button></form>
        @endif
        @if($order->order_status === \App\OrderStatus::Cancelled)
            <p class="notice" role="status">{{ $order->payment_status === 'expired' ? 'Төлбөрийн хугацаа дууссан тул захиалга цуцлагдлаа.' : 'Энэ захиалга цуцлагдсан.' }} Сагсаа шалгаад шинээр захиална уу.</p>
            <a class="button button-primary" href="{{ route('checkout.index') }}">Дахин захиалах</a>
        @elseif($order->stock_state === 'reserved' && $order->reservation_expires_at)
            <p class="checkout-help reservation-note"><x-icon name="clock" />Бараа таны нэр дээр <strong>{{ $order->reservation_expires_at->format('H:i') }}</strong> хүртэл хадгалагдана. Энэ хугацаанд төлбөрөө хийнэ үү.</p>
        @else
            <p class="checkout-help">Захиалгын бүтээгдэхүүн, үнэ хадгалагдсан.</p>
        @endif
        <a class="text-link" href="{{ route('cart.index') }}">Сагс руу буцах</a>
    </section>
</div>
@endsection
