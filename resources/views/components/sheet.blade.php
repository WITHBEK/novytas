@props(['columns', 'rows' => 0, 'empty' => 'Мэдээлэл алга.'])
{{-- Spreadsheet-style grid: column letters, row numbers, sticky header, scrolls sideways on phones. --}}
<div {{ $attributes->class('sheet-wrap') }}>
    <table class="sheet">
        <thead>
            <tr class="sheet-letters" aria-hidden="true"><th class="sheet-corner"></th>@foreach($columns as $column)<th>{{ chr(65 + $loop->index) }}</th>@endforeach</tr>
            <tr><th class="sheet-rownum" scope="col"><span class="sr-only">Мөр</span>#</th>@foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr>
        </thead>
        <tbody>
            {{ $slot }}
            @if($rows === 0)<tr><th scope="row" class="sheet-rownum">1</th><td colspan="{{ count($columns) }}" class="sheet-empty">{{ $empty }}</td></tr>@endif
        </tbody>
    </table>
</div>
