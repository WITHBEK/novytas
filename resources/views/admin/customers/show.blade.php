@extends('admin.layouts.app')
@section('title', $customer->name ?: 'Хэрэглэгч #'.$customer->id)
@section('back', route('admin.customers.index'))
@section('content')
<div class="stats-grid kpi-strip order-kpis">
    <x-admin.stat label="Захиалга" :value="number_format($customer->orders_count)" icon="orders" />
    <x-admin.stat label="Худалдан авалт" :value="number_format((int) $customer->paid_total).' ₮'" icon="payments" hint="Төлөгдсөн захиалгууд" />
    <x-admin.stat label="Бүртгүүлсэн" :value="$customer->created_at->format('Y.m.d')" icon="clock" />
    <x-admin.stat label="Сүүлд нэвтэрсэн" :value="$customer->last_login_at?->format('Y.m.d') ?? '—'" icon="check" />
</div>
<div class="order-detail-grid">
    <div class="order-main">
        <section class="panel"><h2>Захиалгууд</h2>
            @include('admin.orders.table', ['orders' => $orders])
            <x-admin.pagination :items="$orders" />
        </section>
    </div>
    <aside class="order-rail">
        <section class="panel"><h2>Хэрэглэгч</h2>
            <dl>
                <dt>Нэр</dt><dd>{{ $customer->name ?: '—' }}</dd>
                <dt>Утас</dt><dd>{{ $customer->phone ?: '—' }}</dd>
                <dt>Имэйл</dt><dd>{{ $customer->email ?: '—' }}</dd>
                <dt>Нэвтрэх арга</dt><dd>{{ collect([$customer->password ? 'Утас + код' : null, $customer->google_id ? 'Google' : null])->filter()->join(', ') ?: '—' }}</dd>
            </dl>
        </section>
        @if($customer->phone)
        <section class="panel"><h2>Нэвтрэх код</h2>
            @if(session('temporary_password'))
                <div class="notice success" role="status"><strong>Түр код:</strong> <code class="temp-password">{{ session('temporary_password') }}</code><br>Үүнийг хэрэглэгчид утсаар хэлж, нэвтэрсний дараа "Миний бүртгэл" хэсгээс кодоо солихыг зөвлөнө үү. Энэ код дахин харагдахгүй.</div>
            @endif
            <p class="muted">Хэрэглэгч кодоо мартсан бол 6 оронтой түр код үүсгэнэ. Хуучин код ажиллахаа больж, бүх төхөөрөмжөөс гарна.</p>
            <form action="{{ route('admin.customers.password', $customer->id) }}" method="POST" class="stack" data-confirm="Шинэ түр код үүсгэх үү? Хуучин код ажиллахаа болино." data-confirm-label="Үүсгэх">
                @csrf<button class="secondary">Түр код үүсгэх</button>
            </form>
        </section>
        @endif
        <section class="panel"><h2>Төлөв</h2>
            <p><x-admin.status :value="(int) $customer->is_active" /></p>
            <p class="muted">{{ $customer->is_active ? 'Идэвхгүй болговол хэрэглэгч бүх төхөөрөмжөөсөө гарч, дахин нэвтэрч чадахгүй. Захиалгын түүх хадгалагдана.' : 'Энэ хэрэглэгч нэвтэрч чадахгүй. Идэвхжүүлбэл дахин нэвтрэх боломжтой болно.' }}</p>
            <form action="{{ route('admin.customers.status', $customer->id) }}" method="POST" class="stack" @if($customer->is_active) data-confirm="Хэрэглэгчийг идэвхгүй болгох уу? Тэр бүх төхөөрөмжөөсөө гарна." data-confirm-label="Идэвхгүй болгох" @endif>
                @csrf @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}">
                <button @class(['danger' => $customer->is_active, 'secondary' => ! $customer->is_active])>{{ $customer->is_active ? 'Идэвхгүй болгох' : 'Идэвхжүүлэх' }}</button>
            </form>
        </section>
    </aside>
</div>
@endsection
