@props(['title', 'subtitle' => null])
<div class="page-header">
    <div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @if (isset($actions) && ! $actions->isEmpty())
        <div class="d-flex flex-wrap gap-2 no-print">{{ $actions }}</div>
    @endif
</div>
