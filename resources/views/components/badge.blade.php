@props(['tone' => 'secondary', 'icon' => null])
<span {{ $attributes->merge(['class' => "badge-soft tone-$tone"]) }}>@if($icon)<i class="bi {{ $icon }}"></i>@endif{{ $slot }}</span>
