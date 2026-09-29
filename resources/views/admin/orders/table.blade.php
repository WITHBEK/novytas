<div class="table-wrap"><table><thead><tr><th>Захиалга</th><th>Хэрэглэгч</th><th>Утас</th><th>Нийт</th><th>Төлбөр</th><th>Захиалгын төлөв</th><th>Огноо</th><th><span class="sr-only">Үйлдэл</span></th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td><a href="{{ route('admin.orders.show', $order->id) }}">{{ $order->order_number }}</a></td><td>{{ $order->customer_name }}</td><td>{{ $order->phone }}</td><td class="nowrap">{{ number_format($order->total) }} ₮</td><td><x-admin.status :value="$order->payment_status" />@if($order->attention_reason) <span class="badge bad" title="{{ $order->attentionLabel() }}">Анхаарах</span>@endif</td><td><x-admin.status :value="$order->order_status" /></td><td class="nowrap">{{ $order->created_at->format('Y-m-d H:i') }}</td><td><x-admin.actions><a href="{{ route('admin.orders.show', $order->id) }}">Дэлгэрэнгүй</a></x-admin.actions></td></tr>
@empty<tr><td colspan="8" class="empty">Захиалга олдсонгүй.</td></tr>@endforelse
</tbody></table></div>
