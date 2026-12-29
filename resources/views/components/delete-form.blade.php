@props(['action', 'message' => 'Bu kayıt kalıcı olarak silinecek.', 'label' => null, 'class' => 'btn btn-sm btn-outline-danger btn-icon', 'method' => 'DELETE'])
<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" class="d-inline">
    @csrf
    @method($method)
    <button type="submit" class="{{ $class }}" title="{{ $label ?? 'Sil' }}" data-no-lock><i class="bi bi-trash"></i>@if($label) <span class="ms-1">{{ $label }}</span>@endif</button>
</form>
