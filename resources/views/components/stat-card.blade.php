@props(['icon' => 'bi-graph-up', 'label', 'value', 'tone' => 'primary', 'hint' => null, 'href' => null])
@php
    $tag = $href ? 'a' : 'div';
    $iconTone = match ($tone) {
        'danger' => 'tone-danger-text',
        'warning' => 'tone-warning-text',
        'success' => 'tone-success-text',
        default => '',
    };
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="card stat-card h-100">
    <div class="stat-card-top">
        <span class="stat-label text-truncate">{{ $label }}</span>
        <span class="stat-card-icon {{ $iconTone }}"><i class="bi {{ $icon }}"></i></span>
    </div>
    <div>
        <div class="stat-value">{{ $value }}</div>
        @if ($hint)<div class="stat-hint mt-1">{{ $hint }}</div>@endif
    </div>
</{{ $tag }}>
