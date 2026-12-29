@extends('layouts.app')
@section('title', 'Akıllı Kurumsal Hesaplama Merkezi')
@section('breadcrumb')
    <li class="breadcrumb-item">Analiz</li>
    <li class="breadcrumb-item active">Hesaplama Merkezi</li>
@endsection

@section('content')
<x-page-header title="Akıllı Kurumsal Hesaplama Merkezi" subtitle="Güvenli matematik motoru, finansal, proje, eğitim ve demirbaş hesaplama araçları.">
    <x-slot:actions>
        @can('calculator.history')
            <a href="{{ route('hesaplama.export', 'pdf') }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-pdf text-danger"></i>PDF Rapor</a>
            <a href="{{ route('hesaplama.export', 'xlsx') }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel text-success"></i>Excel Rapor</a>
        @endcan
    </x-slot:actions>
</x-page-header>

@if($errors->has('calc'))
    <div class="alert alert-danger py-2 small"><strong>Hesaplama Hatası:</strong> {{ $errors->first('calc') }}</div>
@endif

@if($lastResult)
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="fw-semibold mb-1"><i class="bi bi-check2-circle me-1"></i>{{ $lastResult['title'] }}</div>
            <div class="d-flex flex-wrap gap-3 small">
                @foreach($lastResult['outputs'] as $k => $v)
                    <span><strong>{{ $k }}:</strong> {{ is_numeric($v) ? number_format((float) $v, 2, ',', '.') : $v }}</span>
                @endforeach
            </div>
        </div>
        @can('document-studio.create')
            <form method="POST" action="{{ route('hesaplama.studio', $lastResult['id']) }}">@csrf
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-file-earmark-richtext"></i>Belge Stüdyosu'na Aktar</button>
            </form>
        @endcan
    </div>
@endif

<ul class="nav nav-pills-shadcn mb-3" role="tablist">
    @foreach($categories as $k => $lbl)
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === $k ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => $k]) }}">{{ $lbl }}</a>
        </li>
    @endforeach
</ul>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold">{{ $categories[$activeTab] ?? 'Hesaplama' }}</div>
            <div class="card-body">
                @if($activeTab === 'standart')
                    <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="category" value="standart">
                        <input type="hidden" name="operation" value="ifade">
                        <div class="col-12">
                            <label class="form-label">Matematiksel İfade (Güvenli Motor · +, -, *, /, ^, %, sqrt(), parantez)</label>
                            <input type="text" name="inputs[expression]" value="{{ old('inputs.expression', '(12500 * 1,20) + sqrt(144)') }}" class="form-control font-monospace" placeholder="Örn: (45000 * 1,20) - 10%" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Açıklama / Başlık (İsteğe Bağlı)</label>
                            <input type="text" name="title" class="form-control form-control-sm" placeholder="Örn: KDV dahil ekipman maliyeti">
                        </div>
                        @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-calculator"></i>Hesapla</button></div>@endcan
                    </form>
                @elseif($activeTab === 'finansal')
                    <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="category" value="finansal">
                        <div class="col-md-6">
                            <label class="form-label">Finansal İşlem *</label>
                            <select name="operation" class="form-select">
                                <option value="kdv_haric_to_dahil">KDV Hariç → KDV Dahil</option>
                                <option value="kdv_dahil_to_haric">KDV Dahil → KDV Hariç</option>
                                <option value="indirim">İndirim Hesaplama</option>
                                <option value="artis_azalis">Artış / Azalış Yüzdesi</option>
                                <option value="butce_destek">Bütçe, Destek ve Eş Finansman</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Tutar / Toplam Bütçe (₺)</label><input type="text" name="inputs[tutar]" class="form-control" placeholder="100000"></div>
                        <div class="col-md-4"><label class="form-label">KDV / Destek / İndirim (%)</label><input type="text" name="inputs[kdv_orani]" value="20" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Eski Değer / Destek Oranı (%)</label><input type="text" name="inputs[destek_orani]" value="75" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Yeni Değer / Harcanan (₺)</label><input type="text" name="inputs[harcanan]" value="0" class="form-control"></div>
                        <input type="hidden" name="inputs[toplam_butce]" id="finToplamButce">
                        @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit" onclick="document.getElementById('finToplamButce').value=this.form.querySelector('[name=&quot;inputs[tutar]&quot;]').value;"><i class="bi bi-cash-coin"></i>Hesapla</button></div>@endcan
                    </form>
                @elseif($activeTab === 'proje')
                    <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="category" value="proje">
                        <input type="hidden" name="operation" value="sure_ve_maliyet">
                        <div class="col-md-6"><label class="form-label">Başlangıç Tarihi *</label><input type="date" name="inputs[start_date]" value="{{ now()->toDateString() }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Bitiş Tarihi *</label><input type="date" name="inputs[end_date]" value="{{ now()->addYear()->toDateString() }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Planlanan Bütçe (₺)</label><input type="text" name="inputs[total_budget]" value="360000" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Gerçekleşen Bütçe (₺)</label><input type="text" name="inputs[actual_budget]" value="120000" class="form-control"></div>
                        <div class="col-md-2"><label class="form-label">Biten İP</label><input type="number" name="inputs[completed_wp]" value="2" class="form-control"></div>
                        <div class="col-md-2"><label class="form-label">Toplam İP</label><input type="number" name="inputs[total_wp]" value="5" class="form-control"></div>
                        @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-kanban"></i>Proje Hesapla</button></div>@endcan
                    </form>
                @elseif($activeTab === 'egitim')
                    @php($sub = request('alt', 'yemek_kisi'))
                    <ul class="nav nav-tabs mb-3 small">
                        <li class="nav-item"><a class="nav-link {{ $sub === 'yemek_kisi' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'yemek_kisi']) }}">Yemek (Kişi Başı)</a></li>
                        <li class="nav-item"><a class="nav-link {{ $sub === 'yemek_toplu' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'yemek_toplu']) }}">Yemek (Toplu)</a></li>
                        <li class="nav-item"><a class="nav-link {{ $sub === 'ulasim_kisi' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'ulasim_kisi']) }}">Ulaşım (Kişi Başı)</a></li>
                        <li class="nav-item"><a class="nav-link {{ $sub === 'ulasim_toplu' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'ulasim_toplu']) }}">Ulaşım (Toplu)</a></li>
                        <li class="nav-item"><a class="nav-link {{ $sub === 'butce' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'butce']) }}">Etkinlik Toplam Bütçesi</a></li>
                        <li class="nav-item"><a class="nav-link {{ $sub === 'doluluk' ? 'active' : '' }}" href="{{ route('hesaplama.index', ['sekme' => 'egitim', 'alt' => 'doluluk']) }}">Doluluk & Eğitmen</a></li>
                    </ul>

                    @if($sub === 'yemek_kisi')
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="yemek_kisi_basi">
                            <div class="col-md-4"><label class="form-label">Öğün Türü</label>
                                <select name="inputs[meal_type]" class="form-select">
                                    <option value="kahvalti">Kahvaltı</option>
                                    <option value="ogle" selected>Öğle Yemeği</option>
                                    <option value="aksam">Akşam Yemeği</option>
                                    <option value="ikram">İkram</option>
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label">Kişi Başı Ücret (₺) *</label><input type="text" name="inputs[unit_price]" value="250" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label">Katılımcı Sayısı *</label><input type="number" name="inputs[participants]" value="25" min="1" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Öğün Sayısı</label><input type="number" name="inputs[meal_count]" value="1" min="1" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Gün Sayısı</label><input type="number" name="inputs[days]" value="1" min="1" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">KDV (%)</label><input type="text" name="inputs[vat_rate]" value="10" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">İndirim (%)</label><input type="text" name="inputs[discount_rate]" value="0" class="form-control"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-cup-hot"></i>Yemek Maliyeti Hesapla</button></div>@endcan
                        </form>
                    @elseif($sub === 'yemek_toplu')
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="yemek_toplu">
                            <div class="col-12">
                                <div id="mealItemsWrap" class="vstack gap-2">
                                    <div class="row g-2 align-items-end meal-row">
                                        <div class="col-md-3"><label class="form-label small mb-1">Öğün</label><select name="inputs[items][0][meal_type]" class="form-select form-select-sm"><option value="kahvalti">Kahvaltı</option><option value="ogle" selected>Öğle Yemeği</option><option value="aksam">Akşam Yemeği</option><option value="ikram">İkram</option></select></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Kişi</label><input type="number" name="inputs[items][0][participants]" value="25" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Birim (₺)</label><input type="text" name="inputs[items][0][unit_price]" value="250" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Öğün</label><input type="number" name="inputs[items][0][meal_count]" value="1" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Gün</label><input type="number" name="inputs[items][0][days]" value="1" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.meal-row').remove()"><i class="bi bi-trash"></i></button></div>
                                    </div>
                                    <div class="row g-2 align-items-end meal-row">
                                        <div class="col-md-3"><select name="inputs[items][1][meal_type]" class="form-select form-select-sm"><option value="kahvalti">Kahvaltı</option><option value="ogle">Öğle Yemeği</option><option value="aksam">Akşam Yemeği</option><option value="ikram" selected>İkram</option></select></div>
                                        <div class="col-md-2"><input type="number" name="inputs[items][1][participants]" value="25" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><input type="text" name="inputs[items][1][unit_price]" value="50" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><input type="number" name="inputs[items][1][meal_count]" value="1" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><input type="number" name="inputs[items][1][days]" value="1" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.meal-row').remove()"><i class="bi bi-trash"></i></button></div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-light mt-2" onclick="addMealRow()"><i class="bi bi-plus-lg"></i>Yemek Kalemi Ekle</button>
                            </div>
                            <div class="col-md-4"><label class="form-label">KDV (%)</label><input type="text" name="inputs[vat_rate]" value="10" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">İndirim (%)</label><input type="text" name="inputs[discount_rate]" value="0" class="form-control form-control-sm"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-calculator"></i>Toplu Yemek Hesapla</button></div>@endcan
                        </form>
                        <script>
                            let mealIdx = 2;
                            function addMealRow() {
                                const w = document.getElementById('mealItemsWrap');
                                const div = document.createElement('div');
                                div.className = 'row g-2 align-items-end meal-row';
                                div.innerHTML = `<div class="col-md-3"><select name="inputs[items][${mealIdx}][meal_type]" class="form-select form-select-sm"><option value="kahvalti">Kahvaltı</option><option value="ogle">Öğle Yemeği</option><option value="aksam">Akşam Yemeği</option><option value="ikram">İkram</option></select></div><div class="col-md-2"><input type="number" name="inputs[items][${mealIdx}][participants]" value="25" min="1" class="form-control form-control-sm"></div><div class="col-md-2"><input type="text" name="inputs[items][${mealIdx}][unit_price]" value="100" class="form-control form-control-sm"></div><div class="col-md-2"><input type="number" name="inputs[items][${mealIdx}][meal_count]" value="1" min="1" class="form-control form-control-sm"></div><div class="col-md-2"><input type="number" name="inputs[items][${mealIdx}][days]" value="1" min="1" class="form-control form-control-sm"></div><div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.meal-row').remove()"><i class="bi bi-trash"></i></button></div>`;
                                w.appendChild(div); mealIdx++;
                            }
                        </script>
                    @elseif($sub === 'ulasim_kisi')
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="ulasim_kisi_basi">
                            <div class="col-md-4"><label class="form-label">Ulaşım Türü</label>
                                <select name="inputs[transport_type]" class="form-select">
                                    <option value="otobus">Otobüs</option><option value="minibus">Minibüs</option><option value="servis">Servis</option>
                                    <option value="taksi">Taksi</option><option value="tren">Tren</option><option value="ucak">Uçak</option>
                                    <option value="ozel_arac">Özel Araç</option><option value="diger">Diğer</option>
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label">Sefer / Ücret Tipi</label>
                                <select name="inputs[trip_mode]" class="form-select">
                                    <option value="tek_yon_gidis_donus">Tek Yön Ücret · Gidiş-Dönüş (×2)</option>
                                    <option value="fiyat_gidis_donus">Ücret Zaten Gidiş-Dönüş (×1)</option>
                                    <option value="tek_yon">Sadece Tek Yön (×1)</option>
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label">Kişi Başı Ücret (₺) *</label><input type="text" name="inputs[unit_price]" value="120" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Katılımcı *</label><input type="number" name="inputs[participants]" value="20" min="1" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Gün</label><input type="number" name="inputs[days]" value="1" min="1" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label">Ek Gider (₺)</label><input type="text" name="inputs[extra_cost]" value="0" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label">KDV (%)</label><input type="text" name="inputs[vat_rate]" value="0" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label">İndirim (%)</label><input type="text" name="inputs[discount_rate]" value="0" class="form-control"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-bus-front"></i>Ulaşım Maliyeti Hesapla</button></div>@endcan
                        </form>
                    @elseif($sub === 'ulasim_toplu')
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="ulasim_toplu">
                            <div class="col-12">
                                <div id="transItemsWrap" class="vstack gap-2">
                                    <div class="row g-2 align-items-end trans-row">
                                        <div class="col-md-2"><label class="form-label small mb-1">Tür</label><select name="inputs[items][0][transport_type]" class="form-select form-select-sm"><option value="otobus" selected>Otobüs</option><option value="minibus">Minibüs</option><option value="servis">Servis</option><option value="ucak">Uçak</option><option value="tren">Tren</option><option value="taksi">Taksi</option></select></div>
                                        <div class="col-md-3"><label class="form-label small mb-1">Hesaplama Tipi</label><select name="inputs[items][0][pricing_mode]" class="form-select form-select-sm"><option value="kisi_basi">Kişi Başı</option><option value="arac_kiralama">Araç Kiralama (Adet)</option></select></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Kişi/Adet</label><input type="number" name="inputs[items][0][quantity]" value="20" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Birim (₺)</label><input type="text" name="inputs[items][0][unit_price]" value="150" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><label class="form-label small mb-1">Sefer</label><select name="inputs[items][0][trip_mode]" class="form-select form-select-sm"><option value="tek_yon_gidis_donus">Gidiş-Dönüş ×2</option><option value="fiyat_gidis_donus">Dahil ×1</option><option value="tek_yon">Tek Yön</option></select></div>
                                        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.trans-row').remove()"><i class="bi bi-trash"></i></button></div>
                                    </div>
                                    <div class="row g-2 align-items-end trans-row">
                                        <div class="col-md-2"><select name="inputs[items][1][transport_type]" class="form-select form-select-sm"><option value="minibus" selected>Minibüs</option><option value="otobus">Otobüs</option><option value="servis">Servis</option><option value="ucak">Uçak</option></select></div>
                                        <div class="col-md-3"><select name="inputs[items][1][pricing_mode]" class="form-select form-select-sm"><option value="arac_kiralama" selected>Araç Kiralama (Adet)</option><option value="kisi_basi">Kişi Başı</option></select></div>
                                        <div class="col-md-2"><input type="number" name="inputs[items][1][quantity]" value="2" min="1" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><input type="text" name="inputs[items][1][unit_price]" value="4500" class="form-control form-control-sm"></div>
                                        <div class="col-md-2"><select name="inputs[items][1][trip_mode]" class="form-select form-select-sm"><option value="fiyat_gidis_donus">Dahil ×1</option></select></div>
                                        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.trans-row').remove()"><i class="bi bi-trash"></i></button></div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-light mt-2" onclick="addTransRow()"><i class="bi bi-plus-lg"></i>Ulaşım Kalemi Ekle</button>
                            </div>
                            <div class="col-md-4"><label class="form-label">Ek Giderler (₺)</label><input type="text" name="inputs[extra_cost]" value="0" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">KDV (%)</label><input type="text" name="inputs[vat_rate]" value="0" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">İndirim (%)</label><input type="text" name="inputs[discount_rate]" value="0" class="form-control form-control-sm"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-calculator"></i>Toplu Ulaşım Hesapla</button></div>@endcan
                        </form>
                        <script>
                            let transIdx = 2;
                            function addTransRow() {
                                const w = document.getElementById('transItemsWrap');
                                const div = document.createElement('div');
                                div.className = 'row g-2 align-items-end trans-row';
                                div.innerHTML = `<div class="col-md-2"><select name="inputs[items][${transIdx}][transport_type]" class="form-select form-select-sm"><option value="otobus">Otobüs</option><option value="minibus">Minibüs</option><option value="servis">Servis</option><option value="ucak">Uçak</option><option value="tren">Tren</option><option value="taksi">Taksi</option></select></div><div class="col-md-3"><select name="inputs[items][${transIdx}][pricing_mode]" class="form-select form-select-sm"><option value="kisi_basi">Kişi Başı</option><option value="arac_kiralama">Araç Kiralama (Adet)</option></select></div><div class="col-md-2"><input type="number" name="inputs[items][${transIdx}][quantity]" value="5" min="1" class="form-control form-control-sm"></div><div class="col-md-2"><input type="text" name="inputs[items][${transIdx}][unit_price]" value="200" class="form-control form-control-sm"></div><div class="col-md-2"><select name="inputs[items][${transIdx}][trip_mode]" class="form-select form-select-sm"><option value="tek_yon_gidis_donus">Gidiş-Dönüş ×2</option><option value="fiyat_gidis_donus">Dahil ×1</option><option value="tek_yon">Tek Yön</option></select></div><div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.trans-row').remove()"><i class="bi bi-trash"></i></button></div>`;
                                w.appendChild(div); transIdx++;
                            }
                        </script>
                    @elseif($sub === 'butce')
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="etkinlik_butce">
                            <input type="hidden" name="source_module" value="egitim">
                            <div class="col-md-6">
                                <label class="form-label">İlişkili Eğitim (İsteğe Bağlı)</label>
                                <select name="source_record_id" class="form-select">
                                    <option value="">Bağımsız Etkinlik Bütçesi</option>
                                    @foreach($trainings as $tr)<option value="{{ $tr->id }}">{{ $tr->code }} · {{ $tr->title }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">Katılımcı Sayısı *</label><input type="number" name="inputs[participants]" value="25" min="1" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Yemek (₺)</label><input type="text" name="inputs[meal_total]" value="8250" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Ulaşım (₺)</label><input type="text" name="inputs[transport_total]" value="15000" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Eğitmen (₺)</label><input type="text" name="inputs[trainer_cost]" value="9000" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Konaklama (₺)</label><input type="text" name="inputs[accommodation_cost]" value="0" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Salon / Mekân (₺)</label><input type="text" name="inputs[venue_cost]" value="5000" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Teknik Ekipman (₺)</label><input type="text" name="inputs[equipment_cost]" value="2500" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Kırtasiye / Malzeme (₺)</label><input type="text" name="inputs[stationery_cost]" value="1500" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Diğer Giderler (₺)</label><input type="text" name="inputs[other_cost]" value="0" class="form-control"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-wallet2"></i>Etkinlik Toplam Bütçesini Hesapla</button></div>@endcan
                        </form>
                    @else
                        <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                            @csrf
                            <input type="hidden" name="category" value="egitim">
                            <input type="hidden" name="operation" value="etkinlik_maliyet">
                            <div class="col-md-4"><label class="form-label">Kontenjan</label><input type="number" name="inputs[capacity]" value="25" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Kayıtlı Katılımcı</label><input type="number" name="inputs[registered]" value="20" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Fiili Katılan</label><input type="number" name="inputs[attended]" value="18" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Süre (Saat)</label><input type="text" name="inputs[duration_hours]" value="6" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Eğitmen Saat Ücreti (₺)</label><input type="text" name="inputs[trainer_hourly_rate]" value="1500" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Diğer Giderler (₺)</label><input type="text" name="inputs[other_cost]" value="2000" class="form-control"></div>
                            @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-mortarboard"></i>Eğitim Hesapla</button></div>@endcan
                        </form>
                    @endif
                @else
                    <form method="POST" action="{{ route('hesaplama.compute') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="category" value="demirbas">
                        <div class="col-md-6">
                            <label class="form-label">Demirbaş Hesaplama Türü</label>
                            <select name="operation" class="form-select">
                                <option value="garanti_kalan">Garanti Kalan Gün & Bitiş Tarihi</option>
                                <option value="maliyet">Adet × Birim Maliyet</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Garanti Başlangıç</label><input type="date" name="inputs[warranty_start_date]" value="{{ now()->subYear()->toDateString() }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Garanti Bitiş (İsteğe Bağlı)</label><input type="date" name="inputs[warranty_end_date]" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Garanti Süresi (Ay) / Adet</label><input type="number" name="inputs[warranty_months]" value="24" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Birim Fiyat (₺)</label><input type="text" name="inputs[unit_price]" value="25000" class="form-control"></div>
                        @can('calculator.use')<div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-laptop"></i>Hesapla</button></div>@endcan
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold">Canlı Veritabanı Özeti</div>
            <div class="card-body small">
                @if($assetSummary)
                    <div class="mb-2"><strong>Toplam Demirbaş:</strong> {{ $assetSummary['count'] }} adet · <strong>Toplam Değer:</strong> {{ number_format($assetSummary['total_value'], 2, ',', '.') }} ₺</div>
                    @if($assetSummary['by_category']->isNotEmpty())
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Kategori</th><th>Adet</th><th class="text-end">Toplam (₺)</th></tr></thead>
                            <tbody>
                            @foreach($assetSummary['by_category'] as $row)
                                <tr><td>{{ $row->cat }}</td><td>{{ $row->adet }}</td><td class="text-end">{{ number_format((float) $row->toplam, 2, ',', '.') }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                @else
                    <p class="text-muted mb-0">Demirbaş maliyet özeti için demirbaş görüntüleme yetkisi gerekir.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header fw-semibold">Hesaplama Geçmişi ({{ $history->count() }})</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Tarih</th><th>Kategori</th><th>Başlık / İfade</th><th>Sonuçlar</th><th class="text-end">Aktarım</th></tr></thead>
            <tbody>
            @forelse($history as $h)
                <tr>
                    <td class="small text-nowrap text-muted">{{ $h->created_at->format('d.m.Y H:i') }}</td>
                    <td><x-badge tone="secondary">{{ $categories[$h->category] ?? $h->category }}</x-badge></td>
                    <td class="small"><strong>{{ $h->title }}</strong>@if($h->expression)<div class="font-monospace text-muted">{{ $h->expression }}</div>@endif</td>
                    <td class="small">
                        @foreach($h->outputs_json as $k => $v)
                            <span class="me-2"><strong>{{ $k }}:</strong> {{ is_numeric($v) ? number_format((float) $v, 2, ',', '.') : $v }}</span>
                        @endforeach
                    </td>
                    <td class="text-end text-nowrap">
                        @can('document-studio.create')
                            <form method="POST" action="{{ route('hesaplama.studio', $h) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-light" type="submit" title="Belge Stüdyosu'na Aktar"><i class="bi bi-file-earmark-richtext"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="bi-calculator" title="Henüz hesaplama yapılmadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
