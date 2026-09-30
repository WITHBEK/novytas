<div class="spec-row" data-spec-row>
<x-admin.field :name="'specifications['.$index.'][label_mn]'" label="Нэр" :value="$row['label_mn'] ?? ''" required placeholder="Жишээ: Савлагаа" />
<x-admin.field :name="'specifications['.$index.'][value_mn]'" label="Утга" :value="$row['value_mn'] ?? ''" required placeholder="Жишээ: 1 хайрцагт 6 ширхэг" />
<input type="hidden" name="specifications[{{ $index }}][sort_order]" value="{{ $index }}">
<button type="button" class="danger small" data-remove-spec>Хасах</button>
</div>
