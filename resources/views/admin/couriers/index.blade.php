@extends('admin.layouts.app')
@section('title', 'Хүргэгчид')
@section('title_count', $couriers->count())
@section('content')
<div class="order-detail-grid">
    <div class="order-main">
        <section class="panel"><div class="table-wrap"><table><thead><tr><th>Хүргэгч</th><th>Нэвтрэх нэр</th><th>Одоо хүргэж буй</th><th>Нийт хүргэсэн</th><th>Сүүлд нэвтэрсэн</th><th>Төлөв</th><th><span class="sr-only">Үйлдэл</span></th></tr></thead><tbody>
        @forelse($couriers as $courier)
            <tr>
                <td>{{ $courier->name }}</td>
                <td>{{ $courier->username }}</td>
                <td>{{ number_format($courier->active_count) }}</td>
                <td>{{ number_format($courier->delivered_count) }}</td>
                <td class="nowrap">{{ $courier->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                <td><x-admin.status :value="(int) $courier->is_active" /></td>
                <td><x-admin.actions>
                    <form method="POST" action="{{ route('admin.couriers.status', $courier->id) }}" @if($courier->is_active) data-confirm="{{ $courier->name }}-г идэвхгүй болгох уу? Гараагүй захиалгууд нь буцаж хүлээгдэж буй болно." data-confirm-label="Идэвхгүй болгох" @endif>
                        @csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $courier->is_active ? 0 : 1 }}">
                        <button type="submit" @class(['small', 'danger' => $courier->is_active, 'secondary' => ! $courier->is_active])>{{ $courier->is_active ? 'Идэвхгүй болгох' : 'Идэвхжүүлэх' }}</button>
                    </form>
                    <x-admin.delete :action="route('admin.couriers.destroy', $courier->id)" :message="$courier->name.' хүргэгчийг бүрмөсөн устгах уу? Авсан боловч гараагүй захиалгууд нь бусад хүргэгчид шилжинэ.'" />
                </x-admin.actions></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Хүргэгч бүртгэгдээгүй байна. Баруун талын маягтаар нэмнэ үү.</td></tr>
        @endforelse
        </tbody></table></div></section>
    </div>
    <aside class="order-rail">
        <section class="panel"><h2>Хүргэгч нэмэх</h2>
            <p class="muted">Хүргэгч энэ нэвтрэх нэр, нууц үгээр <strong>{{ url('/delivery/login') }}</strong> хаягаар нэвтэрч, зөвхөн хүргэлтийн хүснэгтээ харна. Захиалгын бараа, хаяг, утасны дугаараас өөр мэдээлэл харагдахгүй.</p>
            <form method="POST" action="{{ route('admin.couriers.store') }}" class="stack">
                @csrf
                <x-admin.field name="name" label="Нэр" required maxlength="150" />
                <x-admin.field name="username" label="Нэвтрэх нэр" required maxlength="100" placeholder="bat.courier" />
                <x-admin.field name="password" label="Нууц үг (10+ тэмдэгт)" type="password" required />
                <button type="submit">Хүргэгч нэмэх</button>
            </form>
        </section>
    </aside>
</div>
@endsection
