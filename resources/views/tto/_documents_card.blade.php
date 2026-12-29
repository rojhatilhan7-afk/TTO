<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Modül Belgeleri ({{ $documents->count() }})</span>
        <small class="text-muted fw-normal">Yüklenen belgeler yönetici onayı ile aktifleşir</small>
    </div>
    <div class="list-group list-group-flush">
        @forelse ($documents as $doc)
            @php($tone = match($doc->approval_status){ 'onaylandi'=>'success', 'reddedildi'=>'danger', 'onay_bekliyor'=>'warning', default=>'secondary' })
            <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <div class="fw-medium text-truncate">
                        <a href="{{ route('dosya.show', $doc) }}">{{ $doc->name }}</a>
                        <x-badge :tone="$tone" class="ms-1">{{ $doc->approval_status_label }}</x-badge>
                    </div>
                    <small class="text-muted">
                        {{ $doc->original_name }} · {{ $doc->formatted_size }} · v{{ $doc->current_version }}
                        @if($doc->rejection_reason)<span class="text-danger ms-1">Ret: {{ $doc->rejection_reason }}</span>@endif
                    </small>
                </div>
                <div class="text-nowrap">
                    @if (auth()->user()->can($downloadPermission) && auth()->user()->can('dosya.download'))
                        <a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-light"><i class="bi bi-download"></i></a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card-body"><x-empty icon="bi-folder2" title="Bu kayda ait belge yok" /></div>
        @endforelse
    </div>
    @can($uploadPermission)
        <form method="POST" action="{{ $uploadRoute }}" enctype="multipart/form-data" class="card-footer d-flex flex-wrap gap-2">
            @csrf
            <input type="text" name="name" class="form-control form-control-sm" style="max-width:220px" placeholder="Belge adı (isteğe bağlı)">
            <input type="file" name="file" class="form-control form-control-sm flex-grow-1" style="max-width:300px" required>
            <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-upload"></i>Yükle (Onaya Gönder)</button>
        </form>
    @endcan
</div>
