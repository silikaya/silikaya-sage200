<div class="delivery-row">
    <div class="fields">
        @foreach (['code' => 'Address code', 'address' => 'Delivery address 1', 'contact' => 'Contact 1', 'phone' => 'Telephone 1'] as $key => $label)
            <label>{{ $label }}
                <input name="delivery[{{ $index }}][{{ $key }}]" value="{{ is_scalar($address[$key] ?? null) ? $address[$key] : '' }}"
                    maxlength="{{ ['code'=>32,'address'=>150,'contact'=>100,'phone'=>40][$key] }}" @required(in_array($key, ['code','address']))>
            </label>
        @endforeach
    </div>
    <div class="bar">
        <label class="check"><input type="radio" name="default_delivery" value="{{ $index }}" @checked(is_scalar($draft['default_delivery'] ?? null) && (string)$draft['default_delivery'] === (string)$index)>Default</label>
        <button type="button" class="quiet" data-copy>Copy</button>
        <button type="button" class="quiet" data-delete>Delete</button>
    </div>
</div>
