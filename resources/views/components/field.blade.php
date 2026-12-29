@props([
    'name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false,
    'options' => [], 'placeholder' => null, 'help' => null, 'col' => 'col-md-6', 'rows' => 3,
    'empty' => 'Seçiniz', 'step' => null, 'min' => null, 'max' => null, 'prefix' => null, 'suffix' => null,
])
@php
    $dot = preg_replace('/\[(.*?)\]/', '.$1', rtrim($name, '[]'));
    $current = old($dot, $value);
    $id = 'f_'.preg_replace('/[^a-z0-9_]/i', '_', $name);
    $invalid = $errors->has($dot) ? 'is-invalid' : '';
@endphp
<div class="{{ $col }}">
    @if ($type === 'checkbox')
        <div class="form-check form-switch mt-2">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input {{ $invalid }}" type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" @checked((bool) $current)>
            <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
        </div>
    @else
        @if ($label)
            <label class="form-label" for="{{ $id }}">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
        @endif

        @if ($prefix || $suffix)<div class="input-group has-validation">@endif
        @if ($prefix)<span class="input-group-text">{{ $prefix }}</span>@endif

        @if ($type === 'textarea')
            <textarea class="form-control {{ $invalid }}" id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" @required($required)>{{ $current }}</textarea>
        @elseif ($type === 'select')
            <select class="form-select {{ $invalid }}" id="{{ $id }}" name="{{ $name }}" @required($required)>
                <option value="">{{ $empty }}</option>
                @foreach ($options as $optValue => $optLabel)
                    <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
                @endforeach
            </select>
        @else
            <input class="form-control {{ $invalid }}" type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
                   value="{{ $type === 'password' ? '' : $current }}" placeholder="{{ $placeholder }}"
                   @if($step) step="{{ $step }}" @endif @if($min !== null) min="{{ $min }}" @endif @if($max !== null) max="{{ $max }}" @endif
                   @required($required) {{ $attributes }}>
        @endif

        @if ($suffix)<span class="input-group-text">{{ $suffix }}</span>@endif
        @if ($prefix || $suffix)</div>@endif

        @error($dot)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @if ($help)<div class="form-text">{{ $help }}</div>@endif
    @endif
</div>
