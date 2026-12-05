@props([
    'label',
    'name',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'required' => false,
    'passwordToggle' => false,
    'confirmTarget' => null,
    'errorBag' => 'default',
])

@php
    $fieldId = $id ?: str_replace(['[', ']', '.', '_'], '-', $name);
    $bag = $errors->getBag($errorBag);
    $errorMessage = $bag->first($name);
    $hasError = $errorMessage !== '';
    $isPassword = $type === 'password';
    $inputValue = $isPassword ? null : old($name, $value);

    $describedBy = [];
    if ($hint) {
        $describedBy[] = $fieldId . '-hint';
    }
    if ($confirmTarget) {
        $describedBy[] = $fieldId . '-match';
    }
    if ($hasError) {
        $describedBy[] = $fieldId . '-error';
    }
    $describedByAttr = count($describedBy) > 0 ? implode(' ', $describedBy) : null;
@endphp

<div class="form-field {{ $hasError ? 'is-invalid' : '' }}">
    <label class="form-label" for="{{ $fieldId }}">
        <span>{{ $label }}</span>
        @if($required)
            <span class="required-mark" aria-hidden="true">*</span>
        @endif
    </label>

    @if($isPassword && $passwordToggle)
        <div class="password-control">
            <input
                id="{{ $fieldId }}"
                name="{{ $name }}"
                type="password"
                @if($placeholder) placeholder="{{ $placeholder }}" @endif
                @if($required) required @endif
                @if($hasError) aria-invalid="true" @endif
                @if($describedByAttr) aria-describedby="{{ $describedByAttr }}" @endif
                data-password-input
                @if($confirmTarget) data-password-confirm="{{ $confirmTarget }}" @endif
                {{ $attributes->class(['form-input', 'is-invalid' => $hasError]) }}
            >
            <button
                class="password-toggle"
                type="button"
                aria-pressed="false"
                aria-label="Show {{ mb_strtolower($label) }}"
                data-password-toggle
                data-label="{{ mb_strtolower($label) }}"
            >Show</button>
        </div>
    @else
        <input
            id="{{ $fieldId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if(! $isPassword && $inputValue !== null) value="{{ $inputValue }}" @endif
            @if($placeholder) placeholder="{{ $placeholder }}" @endif
            @if($required) required @endif
            @if($hasError) aria-invalid="true" @endif
            @if($describedByAttr) aria-describedby="{{ $describedByAttr }}" @endif
            @if($isPassword) data-password-input @endif
            @if($confirmTarget) data-password-confirm="{{ $confirmTarget }}" @endif
            {{ $attributes->class(['form-input', 'is-invalid' => $hasError]) }}
        >
    @endif

    @if($hint)
        <p class="field-help" id="{{ $fieldId }}-hint">{{ $hint }}</p>
    @endif

    @if($confirmTarget)
        <p class="field-feedback" id="{{ $fieldId }}-match" aria-live="polite" hidden></p>
    @endif

    @if($hasError)
        <p class="field-error" id="{{ $fieldId }}-error" role="alert">{{ $errorMessage }}</p>
    @endif
</div>
