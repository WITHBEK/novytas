@extends('admin.layouts.app')
@section('title', 'Хяналтын самбар')
@section('content')
<x-admin.page-header :title="'Сайн байна уу, '.auth('admin')->user()->name" subtitle="NOVYTAS-ийн өнөөдрийн үйл ажиллагааны тойм."><span class="date-chip"><x-admin.icon name="clock" />{{ now()->format('Y.m.d') }}</span></x-admin.page-header>
@if($attentionOrders)<a class="notice error attention-notice" role="alert" href="{{ route('admin.orders.index', ['attention' => 1]) }}"><x-admin.icon name="alert" /><span><strong>{{ $attentionOrders }} захиалга анхаарал шаардаж байна.</strong> Төлбөр орсон ч биелүүлэх боломжгүй (нөөц дутуу эсвэл цуцлагдсан). Нөөц нэмэх эсвэл мөнгийг буцаана уу.</span></a>@endif
<div class="kpi-strip stats-grid">
    <x-admin.stat label="Өнөөдрийн борлуулалт" :value="number_format($todayRevenue).' ₮'" icon="payments" hint="Баталгаажсан төлбөр" />
    <x-admin.stat label="Өнөөдрийн захиалга" :value="number_format($todayOrders)" icon="orders" hint="Өнөөдөр үүссэн" />
    <x-admin.stat label="Хүлээгдэж буй" :value="number_format($orders->pending ?? 0)" icon="clock" hint="Нийт захиалгуудаас" />
    <x-admin.stat label="Төлөгдсөн захиалга" :value="number_format($paidOrders)" icon="check" hint="Баталгаажсан · нийт" />
</div>
<div class="dashboard-grid">
    <div class="dashboard-main">
        <div class="dashboard-pair">
            <x-admin.card title="Борлуулалтын тойм" class="sales-card">
                <span class="muted">Энэ сарын баталгаажсан орлого</span><div class="sales-value">{{ number_format($monthRevenue) }} <small>₮</small></div>
                <p class="muted">Нийт орлого: {{ number_format($revenue) }} ₮</p>
                <div class="sales-blocks">
                    <a href="{{ route('admin.orders.index', ['payment_status' => 'paid']) }}"><span>Төлөгдсөн</span><strong>{{ number_format($paidOrders) }}</strong></a>
                    <a href="{{ route('admin.orders.index', ['order_status' => 'pending']) }}"><span>Хүлээгдэж буй</span><strong>{{ number_format($statusCounts['pending'] ?? 0) }}</strong></a>
                    <a href="{{ route('admin.orders.index', ['order_status' => 'processing']) }}"><span>Бэлтгэж буй</span><strong>{{ number_format($statusCounts['processing'] ?? 0) }}</strong></a>
                    <a href="{{ route('admin.orders.index', ['order_status' => 'delivered']) }}"><span>Хүргэгдсэн</span><strong>{{ number_format($statusCounts['delivered'] ?? 0) }}</strong></a>
                </div>
            </x-admin.card>
            <x-admin.card title="Захиалгын төлөв">
                @foreach(\App\OrderStatus::cases() as $status)
                    <a class="status-row" href="{{ route('admin.orders.index', ['order_status' => $status->value]) }}"><x-admin.status :value="$status" /><strong>{{ number_format($statusCounts[$status->value] ?? 0) }}</strong><x-admin.icon name="arrow" /></a>
                @endforeach
            </x-admin.card>
        </div>
        <x-admin.card title="Сүүлийн захиалгууд"><x-slot:action><a href="{{ route('admin.orders.index') }}">Бүгдийг харах →</a></x-slot:action>
@include('admin.orders.table', ['orders' => $recentOrders])</x-admin.card>
        <x-admin.card title="Нөөц багатай бүтээгдэхүүн"><x-slot:action><span class="muted">Идэвхтэй · 5 ба түүнээс бага</span></x-slot:action>
            @forelse($lowStock as $product)<a class="stock-row" href="{{ route('admin.products.edit', $product->id) }}"><span>{{ $product->name }}@if($product->model)<small class="muted">{{ $product->model }}</small>@endif</span><span class="badge {{ $product->stock_quantity === 0 ? 'bad' : 'pending' }}">{{ $product->stock_quantity }} ширхэг</span></a>
@empty<p class="empty">Нөөц багатай бүтээгдэхүүн байхгүй.</p>
@endforelse
        </x-admin.card>
    </div>
    <aside class="utility-rail" aria-label="Нэмэлт мэдээлэл">
        <x-admin.card title="Товч мэдээлэл"><div class="utility-stats">
            <x-admin.stat label="Захиалга" :value="number_format($orders->order_count)" icon="orders" />
            <x-admin.stat label="Төлөгдсөн" :value="number_format($paidOrders)" icon="payments" />
            <x-admin.stat label="Бүтээгдэхүүн" :value="number_format($products->total)" icon="box" />
            <x-admin.stat label="Нөөцийн дохио" :value="number_format($lowStockCount)" icon="alert" />
        </div></x-admin.card>
        <x-admin.card title="Сүүлийн мэдээлэл">
            @forelse($recentPayments as $payment)<div class="activity-row"><span class="activity-icon"><x-admin.icon name="payments" /></span><div><a href="{{ route('admin.orders.show', $payment->order_id) }}">{{ $payment->order?->order_number }}</a><p>{{ number_format($payment->amount) }} ₮ · <x-admin.status :value="$payment->status" /></p><time class="muted">{{ $payment->created_at->format('m.d H:i') }} · Төлбөр үүссэн</time></div></div>
@empty<p class="muted">Төлбөрийн мэдээлэл байхгүй.</p>
@endforelse
            @foreach($recentProducts as $product)<div class="activity-row"><span class="activity-icon"><x-admin.icon name="box" /></span><div><a href="{{ route('admin.products.edit', $product->id) }}">{{ $product->name }}</a><p class="muted">Бүтээгдэхүүн шинэчилсэн</p><time class="muted">{{ $product->updated_at->format('m.d H:i') }}</time></div></div>
@endforeach
        </x-admin.card>
        <x-admin.card title="Төлбөрийн анхааруулга">
            @foreach(['pending' => 'Хүлээгдэж буй', 'failed' => 'Амжилтгүй', 'expired' => 'Хугацаа дууссан'] as $status => $label)<a class="status-row" href="{{ route('admin.payments.index', ['status' => $status]) }}"><span>{{ $label }}</span><strong>{{ number_format($paymentAlerts[$status] ?? 0) }}</strong></a>
@endforeach
            <p class="muted rail-note">Төлбөрийн төлөв серверийн баталгаажуулалтаар шинэчлэгдэнэ.</p>
        </x-admin.card>
    </aside>
</div>
@endsection
