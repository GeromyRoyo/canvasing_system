@php
    $fieldId = 'item-'.$index;
    $selectedCategory = $item['category'] ?? '';
    $categoryOptions = $categories ?? [];

    if ($selectedCategory !== '' && ! in_array($selectedCategory, $categoryOptions, true)) {
        $categoryOptions[] = $selectedCategory;
    }
@endphp
<div class="card item-row" data-item-row>
    <div class="card-head">
        <h3>Item <span data-item-number>{{ is_numeric($index) ? $index + 1 : '' }}</span></h3>
        <button type="button" class="btn btn-sm btn-ghost" data-remove-item>Remove item</button>
    </div>
    <div class="card-body grid grid-3">
        <div class="field" style="grid-column: span 2;">
            <label for="{{ $fieldId }}-name">Item name</label>
            <div class="item-autocomplete" data-autocomplete>
                <input
                    class="input"
                    type="text"
                    id="{{ $fieldId }}-name"
                    name="items[{{ $index }}][name]"
                    value="{{ $item['name'] ?? '' }}"
                    required
                    maxlength="255"
                    placeholder="Type an item name, e.g. A4 Bond Paper"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    data-item-name
                >
                <div class="autocomplete-menu" data-item-suggestions hidden></div>
            </div>
            <p class="hint">Start typing to filter the item catalog. Choosing a match fills in the category and unit.</p>
        </div>
        <div class="field">
            <label for="{{ $fieldId }}-category">Category</label>
            <select class="select" id="{{ $fieldId }}-category" name="items[{{ $index }}][category]" required data-item-category>
                <option value="">Select category…</option>
                @foreach ($categoryOptions as $category)
                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-row" style="grid-column: 1 / -1;">
            <div class="field">
                <label for="{{ $fieldId }}-quantity">Quantity</label>
                <input class="input" type="number" id="{{ $fieldId }}-quantity" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" min="0.01" step="0.01" required>
            </div>
            <div class="field">
                <label for="{{ $fieldId }}-unit">Unit</label>
                <input class="input" type="text" id="{{ $fieldId }}-unit" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'piece' }}" list="unit-options" required maxlength="40" data-item-unit>
            </div>
        </div>
        <div class="field" style="grid-column: 1 / -1;">
            <label for="{{ $fieldId }}-specifications">Preferred specifications</label>
            <textarea class="textarea" id="{{ $fieldId }}-specifications" name="items[{{ $index }}][specifications]" rows="2" maxlength="2000" placeholder="Brand, model, size, quality, or other requirements">{{ $item['specifications'] ?? '' }}</textarea>
        </div>
    </div>
</div>
