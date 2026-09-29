<div class="spec-row" data-spec-row>
@foreach(['label_mn'=>'Нэр MN', 'label_en'=>'Нэр EN', 'value_mn'=>'Утга MN', 'value_en'=>'Утга EN', 'sort_order'=>'Эрэмбэ'] as $field=>$label)
<x-admin.field :name="'specifications['.$index.']['.$field.']'" :label="$label" :value="$row[$field] ?? ($field === 'sort_order' ? 0 : '')" :type="$field==='sort_order'?'number':'text'" :required="in_array($field, ['label_mn','value_mn'])" />
@endforeach
<button type="button" class="danger small" data-remove-spec>Мөр хасах</button>
</div>
