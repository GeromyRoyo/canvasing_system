@php
    $fieldValue = fn (string $field, string $default = '') => old("items.{$index}.{$field}", $row[$field] ?? $default);
@endphp
<tr class="pr-item-row">
    @if (! empty($row['id']))
        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $row['id'] }}">
    @endif
    <td>
        <input class="input" type="text" name="items[{{ $index }}][item_name]"
            value="{{ $fieldValue('item_name') }}" placeholder="Item description" required>
        <input class="input input-sm mt-1" type="text" name="items[{{ $index }}][specifications]"
            value="{{ $fieldValue('specifications') }}" placeholder="Specifications (optional)">
    </td>
    <td>
        <input class="input" type="text" name="items[{{ $index }}][category]"
            value="{{ $fieldValue('category') }}" placeholder="Category">
    </td>
    <td>
        <input class="input pr-qty" type="number" name="items[{{ $index }}][quantity]"
            value="{{ $fieldValue('quantity', '1') }}" min="0.01" step="0.01" required>
    </td>
    <td>
        <input class="input" type="text" name="items[{{ $index }}][unit]"
            value="{{ $fieldValue('unit') }}" placeholder="unit" required>
    </td>
    <td>
        <input class="input pr-price" type="number" name="items[{{ $index }}][estimated_unit_price]"
            value="{{ $fieldValue('estimated_unit_price', '0') }}" min="0" step="0.01" required>
    </td>
    <td class="pr-line-total">{{ App\Support\Money::format((float) $fieldValue('quantity', 0) * (float) $fieldValue('estimated_unit_price', 0)) }}</td>
    <td>
        <button type="button" class="btn btn-sm btn-ghost remove-pr-item" aria-label="Remove item">&times;</button>
    </td>
</tr>
