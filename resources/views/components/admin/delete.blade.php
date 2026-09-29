@props(['action', 'message' => 'Энэ бичлэгийг устгах уу?'])
<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}">@csrf @method('DELETE')<button type="submit" class="danger small">Устгах</button></form>
