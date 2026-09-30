@props(['action', 'active', 'name'])
<form method="POST" action="{{ $action }}" class="toggle-form">
    @csrf @method('PATCH')
    <input type="hidden" name="is_active" value="{{ $active ? 0 : 1 }}">
    <button type="submit" class="switch" role="switch" aria-checked="{{ $active ? 'true' : 'false' }}" aria-label="{{ $name }} — {{ $active ? 'идэвхгүй болгох' : 'идэвхжүүлэх' }}" title="{{ $active ? 'Дарж идэвхгүй болгоно' : 'Дарж идэвхжүүлнэ' }}">
        <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
        <span class="switch-label">{{ $active ? 'Идэвхтэй' : 'Идэвхгүй' }}</span>
    </button>
</form>
