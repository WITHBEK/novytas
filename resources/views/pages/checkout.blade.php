@extends('layouts.app')
@section('title', 'Захиалга үргэлжлүүлэх — NOVYTAS')
@section('content')
<div class="container">
    <x-breadcrumb :items="['Сагс'=>route('cart.index'), 'Захиалга'=>null]" />
    <div class="cart-heading"><div><span class="eyebrow">ЗАХИАЛГЫН МЭДЭЭЛЭЛ</span><h1>Захиалга үргэлжлүүлэх</h1></div></div>
    @if($cart['adjusted'])<p class="notice" role="status">Нөөц өөрчлөгдсөн тул сагсны тоо ширхэгийг шинэчилсэн. Дүнгээ шалгана уу.</p>@endif
    <div class="checkout-layout">
        <form method="POST" action="{{ route('checkout.store') }}" class="checkout-form" data-lock-submit>
            @csrf<input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
            <h2>Хүргэлтийн мэдээлэл</h2>
            <p class="checkout-help">Бүртгэл үүсгэх шаардлагагүй. Захиалгатай холбоо барих мэдээллээ оруулна уу.</p>
            @guest('web')
                <p class="checkout-signin"><x-icon name="user" /><span><a href="{{ route('login', ['next' => 'checkout']) }}">Нэвтэрвэл</a> мэдээлэл тань бөглөгдөж, захиалга бүртгэлд тань хадгалагдана.</span></p>
            @endguest
            @foreach(['customer_name'=>'Овог нэр', 'phone'=>'Утасны дугаар', 'delivery_address'=>'Хүргэлтийн хаяг', 'note'=>'Нэмэлт тайлбар'] as $field=>$label)
            <div class="checkout-field">
                <label for="checkout-{{ $field }}">{{ $label }} @if($field!=='note')<span aria-hidden="true">*</span>@endif</label>
                @if(in_array($field, ['delivery_address','note']))
                    <textarea id="checkout-{{ $field }}" name="{{ $field }}" rows="4" maxlength="2000" @required($field!=='note') @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror @if($field==='delivery_address') autocomplete="street-address" @endif>{{ old($field, $prefill[$field] ?? "") }}</textarea>
                @else
                    <input id="checkout-{{ $field }}" name="{{ $field }}" type="{{ $field==='phone'?'tel':'text' }}" value="{{ old($field, $prefill[$field] ?? "") }}" maxlength="{{ $field==='phone'?40:150 }}" @if($field==='phone') inputmode="tel" placeholder="9911 2233" @endif autocomplete="{{ $field==='phone'?'tel':'name' }}" required @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror>
                @endif
                @error($field)<p class="checkout-error" id="error-{{ $field }}">{{ $message }}</p>@enderror
            </div>
            @endforeach
            @if(config('payments.driver')==='fake' && app()->environment(['local','testing']))<p class="test-payment-note">Тест горим: бодит QPay төлбөр авахгүй.</p>@endif
            <button class="button button-primary" type="submit">Төлбөр төлөх <x-icon name="arrow" /></button>
            <a class="text-link" href="{{ route('cart.index') }}">Сагсаа өөрчлөх</a>
        </form>
        <aside class="order-summary checkout-summary"><span class="eyebrow">ТАНЫ СОНГОЛТ</span><h2>Захиалгын дүн</h2>
            @foreach($cart['items'] as $item)<div class="checkout-summary-item"><span>{{ $item['product']->name }} <small>× {{ $item['quantity'] }}</small></span><x-price :amount="$item['subtotal']" /></div>@endforeach
            <div><span>Бүтээгдэхүүн</span><x-price :amount="$cart['subtotal']" /></div>
            <div><span>Хүргэлт</span><x-price :amount="$cart['delivery_fee']" /></div>
            <div class="summary-total"><strong>Нийт</strong><x-price :amount="$cart['total']" /></div>
            <p>Захиалга үүсэхэд бараа таны нэр дээр {{ (int) config('shop.reservation_minutes', 30) }} минут хадгалагдана.</p>
        </aside>
    </div>
</div>
@endsection
