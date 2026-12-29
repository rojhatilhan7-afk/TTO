@extends('layouts.app')
@section('title', $asset->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demirbas.index') }}">Demirbaş Yönetimi</a></li>
    <li class="breadcrumb-item active">{{ $asset->asset_no }}</li>
@endsection
@section('content')
<x-page-header :title="$asset->name" :subtitle="$asset->asset_no.($asset->category ? ' · '.$asset->category : '')">
    <x-slot:actions>
        <a href="{{ route('demirbas.etiket', $asset) }}" class="btn btn-light" target="_blank"><i class="bi bi-qr-code me-1"></i>QR Etiket</a>
        @if ($asset->assignments->isNotEmpty())
            <a href="{{ route('demirbas.tutanak', $asset) }}" class="btn btn-light" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i>Son Tutanak</a>
        @endif
        @if ($asset->invoice_path)
            <a href="{{ route('demirbas.fatura', $asset) }}" class="btn btn-light"><i class="bi bi-download me-1"></i>Fatura</a>
        @endif
        @can('demirbas.update')
            <a href="{{ route('demirbas.edit', $asset) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Düzenle</a>
        @endcan
        @can('demirbas.delete')
            <x-delete-form :action="route('demirbas.destroy', $asset)" message="Demirbaş silinecek: {{ $asset->name }}" label="Sil" class="btn btn-outline-danger" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-5">
        {{-- Demirbaş Detayı --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Demirbaş Bilgileri</span>
                <x-badge :tone="$asset->status_tone">{{ $asset->status_label }}</x-badge>
            </div>
            <div class="card-body">
                <dl class="meta-list mb-0">
                    <dt>Demirbaş No</dt><dd><code>{{ $asset->asset_no }}</code></dd>
                    <dt>Kategori</dt><dd>{{ $asset->category ?: '—' }}</dd>
                    <dt>Marka / Model</dt><dd>{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</dd>
                    <dt>Seri No</dt><dd>{{ $asset->serial_number ?: '—' }}</dd>
                    <dt>Konum</dt><dd>{{ $asset->location ?: '—' }}</dd>
                    <dt>Birim</dt><dd>{{ $asset->unit ?: '—' }}</dd>
                    <dt>Zimmetli Personel</dt>
                    <dd>
                        @if ($asset->personnel)
                            <span class="fw-semibold">{{ $asset->personnel->full_name }}</span>
                            @if ($asset->personnel->department)
                                <small class="text-muted">({{ $asset->personnel->department }})</small>
                            @endif
                        @else
                            —
                        @endif
                    </dd>
                    <dt>Satın Alma</dt><dd>{{ $asset->purchase_date?->format('d.m.Y') ?? '—' }}</dd>
                    <dt>Satıcı / Tedarikçi</dt><dd>{{ $asset->supplier ?: '—' }}</dd>
                    <dt>Adet / Birim Fiyat</dt><dd>{{ $asset->quantity ?? 1 }} adet @if($asset->unit_price !== null) · {{ number_format((float) $asset->unit_price, 2, ',', '.') }} ₺ @endif</dd>
                    <dt>Toplam Bedel</dt><dd>{{ $asset->price !== null ? number_format((float) $asset->price, 2, ',', '.').' ₺' : '—' }}</dd>
                    <dt>Fatura No</dt><dd>{{ $asset->invoice_no ?: '—' }}</dd>
                    <dt>Garanti Durumu</dt>
                    <dd>
                        @php($wStatus = $asset->computeWarrantyStatus())
                        @php($wTone = match($wStatus){ 'aktif'=>'success', 'yaklasiyor'=>'warning', 'suresi_dolmus'=>'danger', default=>'secondary' })
                        <x-badge :tone="$wTone">{{ $asset->warranty_status_label }}</x-badge>
                        @if ($asset->warranty_start_date || $asset->warranty_end_date)
                            <div class="small text-muted mt-1">{{ $asset->warranty_start_date?->format('d.m.Y') ?? '—' }} → {{ $asset->warranty_end_date?->format('d.m.Y') ?? '—' }}</div>
                        @endif
                    </dd>
                </dl>
                @if ($asset->notes)
                    <hr>
                    <div class="small text-muted">{{ $asset->notes }}</div>
                @endif
            </div>
        </div>

        {{-- QR Kod Kartı --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">QR Kod</span>
                <a href="{{ route('demirbas.qr', $asset) }}" class="btn btn-sm btn-light" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i>SVG</a>
            </div>
            <div class="card-body text-center">
                <div class="d-inline-block p-3 rounded" style="background: #ffffff; border: 1px solid var(--tto-border)">
                    {!! $qrSvg !!}
                </div>
                <div class="small text-muted mt-2">{{ $asset->asset_no }}</div>
                <a href="{{ route('demirbas.etiket', $asset) }}" class="btn btn-sm btn-outline-primary mt-2" target="_blank"><i class="bi bi-printer me-1"></i>Yazdırılabilir Etiket</a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        {{-- İşlemler --}}
        @can('demirbas.assign')
        <div class="card mb-4">
            <div class="card-header fw-semibold">Demirbaş İşlemleri</div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <ul class="nav nav-pills mb-3 gap-1" role="tablist">
                    @if ($asset->status === 'aktif' && ! $asset->personnel_id)
                        <li class="nav-item"><button class="nav-link active btn-sm" data-bs-toggle="pill" data-bs-target="#op-zimmet" type="button">Zimmetle</button></li>
                    @endif
                    @if ($asset->activeAssignment)
                        <li class="nav-item"><button class="nav-link active btn-sm" data-bs-toggle="pill" data-bs-target="#op-iade" type="button">İade Al</button></li>
                        <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#op-devir" type="button">Personel Devri</button></li>
                    @endif
                    <li class="nav-item"><button class="nav-link @if(! $asset->activeAssignment && ! ($asset->status === 'aktif' && ! $asset->personnel_id)) active @endif btn-sm" data-bs-toggle="pill" data-bs-target="#op-konum" type="button">Konum Değiştir</button></li>
                    <li class="nav-item"><button class="nav-link btn-sm" data-bs-toggle="pill" data-bs-target="#op-bakim" type="button">Bakım / Onarım Aç</button></li>
                </ul>

                <div class="tab-content">
                    {{-- Zimmetle --}}
                    @if ($asset->status === 'aktif' && ! $asset->personnel_id)
                    <div class="tab-pane fade show active" id="op-zimmet">
                        <form method="POST" action="{{ route('demirbas.zimmetle', $asset) }}" class="row g-3">
                            @csrf
                            <x-field name="personnel_id" type="select" label="Personel" :options="$personnel->pluck('full_name', 'id')" required col="col-md-6" />
                            <x-field name="assigned_at" type="datetime-local" label="Zimmet Tarihi" :value="now()->format('Y-m-d\TH:i')" col="col-md-6" />
                            <x-field name="delivery_note" type="textarea" label="Teslim Notu" rows="2" col="col-12" />
                            <div class="col-12"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-person-plus me-1"></i>Zimmetle</button></div>
                        </form>
                    </div>
                    @endif

                    {{-- İade Al --}}
                    @if ($asset->activeAssignment)
                    <div class="tab-pane fade show active" id="op-iade">
                        <form method="POST" action="{{ route('demirbas.iade', $asset) }}" class="row g-3">
                            @csrf
                            <x-field name="condition_on_return" label="İade Durumu / Kondisyon" placeholder="Örn: Sağlam, çiziksiz" col="col-md-6" />
                            <x-field name="new_status" type="select" label="İade Sonrası Durum" :options="['aktif' => 'Aktif (Boşta)', 'bakimda' => 'Bakımda', 'ariza' => 'Arızalı', 'hurda' => 'Hurda']" value="aktif" col="col-md-6" />
                            <x-field name="return_note" type="textarea" label="İade Notu" rows="2" col="col-12" />
                            <div class="col-12"><button class="btn btn-warning btn-sm" type="submit"><i class="bi bi-box-arrow-in-left me-1"></i>İade Al</button></div>
                        </form>
                    </div>

                    {{-- Personel Devri --}}
                    <div class="tab-pane fade" id="op-devir">
                        <form method="POST" action="{{ route('demirbas.devir', $asset) }}" class="row g-3">
                            @csrf
                            <x-field name="personnel_id" type="select" label="Yeni Personel" :options="$personnel->where('id', '!=', $asset->personnel_id)->pluck('full_name', 'id')" required col="col-md-6" />
                            <x-field name="condition_on_return" label="Devir Kondisyonu" placeholder="Örn: Çalışır durumda" col="col-md-6" />
                            <x-field name="delivery_note" label="Yeni Teslim Notu" col="col-12" />
                            <div class="col-12"><button class="btn btn-info btn-sm text-white" type="submit"><i class="bi bi-arrow-left-right me-1"></i>Personel Devret</button></div>
                        </form>
                    </div>
                    @endif

                    {{-- Konum Değiştir --}}
                    <div class="tab-pane fade @if(! $asset->activeAssignment && ! ($asset->status === 'aktif' && ! $asset->personnel_id)) show active @endif" id="op-konum">
                        <form method="POST" action="{{ route('demirbas.konum', $asset) }}" class="row g-3">
                            @csrf
                            <x-field name="location" label="Yeni Konum" :value="$asset->location" col="col-md-6" />
                            <x-field name="unit" label="Yeni Birim" :value="$asset->unit" col="col-md-6" />
                            <div class="col-12"><button class="btn btn-secondary btn-sm" type="submit"><i class="bi bi-geo-alt me-1"></i>Konumu Güncelle</button></div>
                        </form>
                    </div>

                    {{-- Bakım / Onarım Aç --}}
                    <div class="tab-pane fade" id="op-bakim">
                        <form method="POST" action="{{ route('demirbas.bakim.store', $asset) }}" class="row g-3">
                            @csrf
                            <x-field name="type" type="select" label="Tür" :options="['bakim' => 'Bakım', 'onarim' => 'Onarım']" value="bakim" required col="col-md-4" />
                            <x-field name="status" type="select" label="Durum" :options="['devam' => 'Devam Ediyor', 'planli' => 'Planlı', 'tamamlandi' => 'Tamamlandı']" value="devam" required col="col-md-4" />
                            <x-field name="started_at" type="date" label="Başlangıç Tarihi" :value="now()->toDateString()" required col="col-md-4" />
                            <x-field name="vendor" label="Servis / Firma" col="col-md-6" />
                            <x-field name="cost" type="number" step="0.01" min="0" label="Maliyet" suffix="₺" col="col-md-6" />
                            <x-field name="description" type="textarea" label="Açıklama" rows="2" required col="col-12" />
                            <div class="col-12"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-wrench me-1"></i>Bakım Kaydı Oluştur</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        {{-- Zimmet Geçmişi --}}
        <div class="card mb-4">
            <div class="card-header fw-semibold">Zimmet Geçmişi</div>
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Personel</th>
                            <th>Zimmet Tarihi</th>
                            <th>İade Tarihi</th>
                            <th>Notlar</th>
                            <th class="text-end">Tutanak</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($asset->assignments as $a)
                        <tr>
                            <td class="fw-semibold">{{ $a->personnel?->full_name ?? '—' }}</td>
                            <td class="small text-nowrap">{{ $a->assigned_at?->format('d.m.Y H:i') }}</td>
                            <td class="small text-nowrap">
                                @if ($a->returned_at)
                                    {{ $a->returned_at->format('d.m.Y H:i') }}
                                @else
                                    <x-badge tone="primary">Aktif Zimmet</x-badge>
                                @endif
                            </td>
                            <td class="small text-muted">
                                @if ($a->delivery_note)<div>Teslim: {{ $a->delivery_note }}</div>@endif
                                @if ($a->return_note)<div>İade: {{ $a->return_note }}</div>@endif
                                @if ($a->condition_on_return)<div>Kondisyon: {{ $a->condition_on_return }}</div>@endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('demirbas.tutanak', [$asset, $a]) }}" class="btn btn-sm btn-outline-secondary btn-icon" target="_blank" title="PDF Tutanak"><i class="bi bi-file-earmark-pdf"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="bi-person-badge" title="Zimmet kaydı yok" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bakım / Onarım Geçmişi --}}
        <div class="card">
            <div class="card-header fw-semibold">Bakım / Onarım Geçmişi</div>
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tarih</th>
                            <th>Tür</th>
                            <th>Açıklama / Servis</th>
                            <th class="text-end">Maliyet</th>
                            <th>Durum</th>
                            <th class="text-end">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($asset->maintenances as $m)
                        <tr>
                            <td class="small text-nowrap">
                                {{ $m->started_at?->format('d.m.Y') }}
                                @if ($m->completed_at)<div class="text-muted">Bitiş: {{ $m->completed_at->format('d.m.Y') }}</div>@endif
                            </td>
                            <td><x-badge tone="secondary">{{ $m->type_label }}</x-badge></td>
                            <td class="small">
                                <div>{{ $m->description }}</div>
                                @if ($m->vendor)<div class="text-muted">{{ $m->vendor }}</div>@endif
                            </td>
                            <td class="text-end text-nowrap small">{{ $m->cost !== null ? number_format((float) $m->cost, 2, ',', '.').' ₺' : '—' }}</td>
                            <td><x-badge :tone="$m->status_tone">{{ $m->status_label }}</x-badge></td>
                            <td class="text-end text-nowrap">
                                @if ($m->status !== 'tamamlandi')
                                    @can('demirbas.assign')
                                        <form method="POST" action="{{ route('demirbas.bakim.tamamla', $m) }}" class="d-inline" data-confirm="Bu bakım kaydı tamamlandı olarak işaretlenecek.">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Tamamla"><i class="bi bi-check-lg"></i></button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="bi-wrench" title="Bakım/onarım kaydı yok" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
