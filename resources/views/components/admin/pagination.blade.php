@props(['items'])
<div class="pagination"><span>{{ $items->total() }} бичлэг · {{ $items->currentPage() }}/{{ $items->lastPage() }}</span>
<div class="actions">@if($items->previousPageUrl())<a class="button secondary" href="{{ $items->previousPageUrl() }}">← Өмнөх</a>@endif
@if($items->nextPageUrl())<a class="button secondary" href="{{ $items->nextPageUrl() }}">Дараах →</a>@endif</div></div>
