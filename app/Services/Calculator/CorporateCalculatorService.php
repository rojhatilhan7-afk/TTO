<?php

namespace App\Services\Calculator;

use Illuminate\Support\Carbon;

class CorporateCalculatorService
{
    public function __construct(private SafeMathEvaluator $math) {}

    /** @return array<string, mixed> */
    public function compute(string $category, string $operation, array $inputs): array
    {
        return match ($category) {
            'standart' => $this->computeStandard($inputs),
            'finansal' => $this->computeFinancial($operation, $inputs),
            'proje' => $this->computeProject($operation, $inputs),
            'egitim' => $this->computeTraining($operation, $inputs),
            'demirbas' => $this->computeAsset($operation, $inputs),
            default => throw new \InvalidArgumentException('Geçersiz hesaplama kategorisi.'),
        };
    }

    private function computeStandard(array $in): array
    {
        $expr = (string) ($in['expression'] ?? '');
        $val = $this->math->evaluate($expr);

        return ['Sonuç' => $val, 'Formatlı Sonuç' => number_format($val, 2, ',', '.')];
    }

    private function computeFinancial(string $op, array $in): array
    {
        $n = fn (string $k, float $def = 0) => isset($in[$k]) && $in[$k] !== '' ? SafeMathEvaluator::parseTurkishNumber($in[$k]) : $def;

        return match ($op) {
            'kdv_haric_to_dahil' => (function () use ($n) {
                $tutar = $n('tutar');
                $oran = $n('kdv_orani', 20);
                $kdv = round($tutar * $oran / 100, 2);

                return ['KDV Hariç Tutar (₺)' => $tutar, 'KDV Oranı (%)' => $oran, 'KDV Tutarı (₺)' => $kdv, 'KDV Dahil Toplam (₺)' => round($tutar + $kdv, 2)];
            })(),
            'kdv_dahil_to_haric' => (function () use ($n) {
                $toplam = $n('tutar');
                $oran = $n('kdv_orani', 20);
                $haric = round($toplam / (1 + $oran / 100), 2);

                return ['KDV Dahil Toplam (₺)' => $toplam, 'KDV Oranı (%)' => $oran, 'KDV Hariç Tutar (₺)' => $haric, 'KDV Tutarı (₺)' => round($toplam - $haric, 2)];
            })(),
            'indirim' => (function () use ($n) {
                $tutar = $n('tutar');
                $oran = $n('oran');
                $indirim = round($tutar * $oran / 100, 2);

                return ['Orijinal Tutar (₺)' => $tutar, 'İndirim Oranı (%)' => $oran, 'İndirim Tutarı (₺)' => $indirim, 'İndirimli Tutar (₺)' => round($tutar - $indirim, 2)];
            })(),
            'artis_azalis' => (function () use ($n) {
                $eski = $n('eski_deger');
                $yeni = $n('yeni_deger');
                if (abs($eski) < 1e-9) {
                    throw new \InvalidArgumentException('Eski değer 0 olamaz.');
                }
                $fark = round($yeni - $eski, 2);
                $pct = round(($fark / $eski) * 100, 2);

                return ['Eski Değer' => $eski, 'Yeni Değer' => $yeni, 'Fark' => $fark, 'Değişim Oranı (%)' => $pct];
            })(),
            'butce_destek' => (function () use ($n) {
                $toplam = $n('toplam_butce');
                $destekOrani = $n('destek_orani', 75);
                $harcanan = $n('harcanan', 0);
                $destek = round($toplam * $destekOrani / 100, 2);
                $esFinansman = round($toplam - $destek, 2);
                $kullanimPct = $toplam > 0 ? round(($harcanan / $toplam) * 100, 2) : 0.0;

                return [
                    'Toplam Bütçe (₺)' => $toplam,
                    'Destek Tutarı (₺)' => $destek,
                    'Eş Finansman (₺)' => $esFinansman,
                    'Kalan Bütçe (₺)' => round($toplam - $harcanan, 2),
                    'Bütçe Kullanım Oranı (%)' => $kullanimPct,
                ];
            })(),
            default => throw new \InvalidArgumentException('Geçersiz finansal işlem.'),
        };
    }

    private function computeProject(string $op, array $in): array
    {
        $n = fn (string $k, float $def = 0) => isset($in[$k]) && $in[$k] !== '' ? SafeMathEvaluator::parseTurkishNumber($in[$k]) : $def;

        return match ($op) {
            'sure_ve_maliyet' => (function () use ($in, $n) {
                $start = Carbon::parse($in['start_date'] ?? '');
                $end = Carbon::parse($in['end_date'] ?? '');
                if ($end->lt($start)) {
                    throw new \InvalidArgumentException('Bitiş tarihi başlangıç tarihinden önce olamaz.');
                }
                $days = (int) $start->diffInDays($end) + 1;
                $months = max(1, (int) round($days / 30));
                $budget = $n('total_budget', 0);
                $actual = $n('actual_budget', 0);
                $completedWp = $n('completed_wp', 0);
                $totalWp = max(1, $n('total_wp', 1));

                return [
                    'Toplam Süre (Gün)' => $days,
                    'Tahmini Süre (Ay)' => $months,
                    'Aylık Ortalama Maliyet (₺)' => round($budget / $months, 2),
                    'Yıllık Maliyet (₺)' => round(($budget / $months) * 12, 2),
                    'Bütçe Gerçekleşme (%)' => $budget > 0 ? round(($actual / $budget) * 100, 2) : 0.0,
                    'Proje İlerleme (%)' => round(($completedWp / $totalWp) * 100, 2),
                ];
            })(),
            'is_paketi_payi' => (function () use ($n) {
                $total = $n('total_budget');
                $wp = $n('wp_budget');
                if ($total <= 0) {
                    throw new \InvalidArgumentException('Toplam bütçe 0\'dan büyük olmalıdır.');
                }

                return [
                    'Toplam Proje Bütçesi (₺)' => $total,
                    'İş Paketi Bütçesi (₺)' => $wp,
                    'İş Paketi Payı (%)' => round(($wp / $total) * 100, 2),
                ];
            })(),
            default => throw new \InvalidArgumentException('Geçersiz proje hesaplaması.'),
        };
    }

    private function computeTraining(string $op, array $in): array
    {
        $n = function (string $k, float $def = 0, bool $allowZero = true) use ($in): float {
            $val = isset($in[$k]) && $in[$k] !== '' ? SafeMathEvaluator::parseTurkishNumber($in[$k]) : $def;
            if ($val < 0) {
                throw new \InvalidArgumentException("Negatif değer girilemez ({$k}).");
            }
            if (! $allowZero && $val <= 0) {
                throw new \InvalidArgumentException("Değer sıfırdan büyük olmalıdır ({$k}).");
            }

            return $val;
        };

        if ($op === 'yemek_kisi_basi') {
            $unit = $n('unit_price', 0);
            $participants = (int) $n('participants', 1, false);
            $mealCount = (int) $n('meal_count', 1, false);
            $days = (int) $n('days', 1, false);
            $vatRate = $n('vat_rate', 0);
            $discountRate = $n('discount_rate', 0);
            $mealTypeLabels = ['kahvalti' => 'Kahvaltı', 'ogle' => 'Öğle Yemeği', 'aksam' => 'Akşam Yemeği', 'ikram' => 'İkram'];
            $mealType = $mealTypeLabels[$in['meal_type'] ?? 'ogle'] ?? ($in['meal_type'] ?? 'Öğle Yemeği');

            $perPerson = round($unit * $mealCount * $days, 2);
            $subtotal = round($perPerson * $participants, 2);
            $discount = round($subtotal * $discountRate / 100, 2);
            $afterDiscount = round($subtotal - $discount, 2);
            $vat = round($afterDiscount * $vatRate / 100, 2);
            $grandTotal = round($afterDiscount + $vat, 2);

            return [
                'Öğün Türü' => $mealType,
                'Katılımcı Sayısı' => $participants,
                'Kişi Başı Toplam (₺)' => $perPerson,
                'Ara Toplam (₺)' => $subtotal,
                'İndirim Tutarı (₺)' => $discount,
                'KDV Tutarı (₺)' => $vat,
                'Genel Toplam Maliyet (₺)' => $grandTotal,
            ];
        }

        if ($op === 'yemek_toplu') {
            $items = $in['items'] ?? [];
            if (! is_array($items) || empty($items)) {
                throw new \InvalidArgumentException('En az bir yemek kalemi eklemelisiniz.');
            }
            $mealTypeLabels = ['kahvalti' => 'Kahvaltı', 'ogle' => 'Öğle Yemeği', 'aksam' => 'Akşam Yemeği', 'ikram' => 'İkram'];
            $vatRate = $n('vat_rate', 0);
            $discountRate = $n('discount_rate', 0);

            $subtotal = 0.0;
            $maxParticipants = 0;
            $byType = [];

            foreach ($items as $idx => $row) {
                $p = (int) SafeMathEvaluator::parseTurkishNumber($row['participants'] ?? 0);
                $u = SafeMathEvaluator::parseTurkishNumber($row['unit_price'] ?? 0);
                $mc = (int) SafeMathEvaluator::parseTurkishNumber($row['meal_count'] ?? 1);
                $d = (int) SafeMathEvaluator::parseTurkishNumber($row['days'] ?? 1);
                if ($p < 0 || $u < 0 || $mc <= 0 || $d <= 0) {
                    throw new \InvalidArgumentException('Yemek kalemi #'.($idx + 1).' için geçersiz veya negatif değer girildi.');
                }
                $lineTotal = round($p * $u * $mc * $d, 2);
                $subtotal += $lineTotal;
                $maxParticipants = max($maxParticipants, $p);
                $typeLabel = $mealTypeLabels[$row['meal_type'] ?? 'ogle'] ?? ($row['meal_type'] ?? 'Diğer');
                $byType[$typeLabel] = round(($byType[$typeLabel] ?? 0) + $lineTotal, 2);
            }

            $subtotal = round($subtotal, 2);
            $discount = round($subtotal * $discountRate / 100, 2);
            $afterDiscount = round($subtotal - $discount, 2);
            $vat = round($afterDiscount * $vatRate / 100, 2);
            $grandTotal = round($afterDiscount + $vat, 2);

            $out = [
                'Kalem Sayısı' => count($items),
                'Ara Toplam (₺)' => $subtotal,
                'İndirim Toplamı (₺)' => $discount,
                'KDV Toplamı (₺)' => $vat,
                'Genel Toplam Maliyet (₺)' => $grandTotal,
                'Kişi Başı Ortalama (₺)' => $maxParticipants > 0 ? round($grandTotal / $maxParticipants, 2) : 0.0,
            ];
            foreach ($byType as $lbl => $amt) {
                $out["Tür · {$lbl} (₺)"] = $amt;
            }

            return $out;
        }

        if ($op === 'ulasim_kisi_basi') {
            $types = [
                'otobus' => 'Otobüs', 'minibus' => 'Minibüs', 'servis' => 'Servis',
                'taksi' => 'Taksi', 'tren' => 'Tren', 'ucak' => 'Uçak',
                'ozel_arac' => 'Özel Araç', 'diger' => 'Diğer',
            ];
            $tType = $types[$in['transport_type'] ?? 'otobus'] ?? ($in['transport_type'] ?? 'Otobüs');
            $unit = $n('unit_price', 0);
            $participants = (int) $n('participants', 1, false);
            $days = (int) $n('days', 1, false);
            $extra = $n('extra_cost', 0);
            $vatRate = $n('vat_rate', 0);
            $discountRate = $n('discount_rate', 0);

            // Yalnızca birim ücret tek yön ise ve gidiş-dönüş seçildiyse katsayı 2 olur; ücret zaten gidiş-dönüşse 1 kalır!
            $tripMode = $in['trip_mode'] ?? 'tek_yon';
            $multiplier = $tripMode === 'tek_yon_gidis_donus' ? 2 : 1;
            $tripLabel = match ($tripMode) {
                'tek_yon_gidis_donus' => 'Gidiş-Dönüş (×2)',
                'fiyat_gidis_donus' => 'Gidiş-Dönüş (Ücret Dahil ×1)',
                default => 'Tek Yön (×1)',
            };

            $perPerson = round($unit * $multiplier * $days, 2);
            $subtotal = round(($perPerson * $participants) + $extra, 2);
            $discount = round($subtotal * $discountRate / 100, 2);
            $afterDiscount = round($subtotal - $discount, 2);
            $vat = round($afterDiscount * $vatRate / 100, 2);
            $grandTotal = round($afterDiscount + $vat, 2);

            return [
                'Ulaşım Türü' => $tType,
                'Sefer Tipi' => $tripLabel,
                'Katılımcı Sayısı' => $participants,
                'Kişi Başı Ulaşım (₺)' => $perPerson,
                'Ek Giderler (₺)' => $extra,
                'İndirim (₺)' => $discount,
                'KDV (₺)' => $vat,
                'Genel Toplam Ulaşım (₺)' => $grandTotal,
                'Kişi Başı Ortalama (₺)' => $participants > 0 ? round($grandTotal / $participants, 2) : 0.0,
            ];
        }

        if ($op === 'ulasim_toplu') {
            $items = $in['items'] ?? [];
            if (! is_array($items) || empty($items)) {
                throw new \InvalidArgumentException('En az bir ulaşım kalemi eklemelisiniz.');
            }
            $types = [
                'otobus' => 'Otobüs', 'minibus' => 'Minibüs', 'servis' => 'Servis',
                'taksi' => 'Taksi', 'tren' => 'Tren', 'ucak' => 'Uçak',
                'ozel_arac' => 'Özel Araç', 'diger' => 'Diğer',
            ];
            $extra = $n('extra_cost', 0);
            $vatRate = $n('vat_rate', 0);
            $discountRate = $n('discount_rate', 0);
            $totalParticipants = 0;
            $subtotal = 0.0;
            $byType = [];

            foreach ($items as $idx => $row) {
                $qty = SafeMathEvaluator::parseTurkishNumber($row['quantity'] ?? 0);
                $unit = SafeMathEvaluator::parseTurkishNumber($row['unit_price'] ?? 0);
                $days = (int) SafeMathEvaluator::parseTurkishNumber($row['days'] ?? 1);
                $mode = $row['pricing_mode'] ?? 'kisi_basi';
                $tripMode = $row['trip_mode'] ?? 'tek_yon';
                $mult = ($mode === 'kisi_basi' && $tripMode === 'tek_yon_gidis_donus') ? 2 : 1;

                if ($qty < 0 || $unit < 0 || $days <= 0) {
                    throw new \InvalidArgumentException('Ulaşım kalemi #'.($idx + 1).' için geçersiz değer girildi.');
                }

                $lineTotal = round($qty * $unit * $mult * $days, 2);
                $subtotal += $lineTotal;
                if ($mode === 'kisi_basi') {
                    $totalParticipants += (int) $qty;
                }
                $lbl = ($types[$row['transport_type'] ?? 'otobus'] ?? 'Diğer').($mode === 'arac_kiralama' ? ' (Kiralama)' : '');
                $byType[$lbl] = round(($byType[$lbl] ?? 0) + $lineTotal, 2);
            }

            $subtotal = round($subtotal + $extra, 2);
            $discount = round($subtotal * $discountRate / 100, 2);
            $afterDiscount = round($subtotal - $discount, 2);
            $vat = round($afterDiscount * $vatRate / 100, 2);
            $grandTotal = round($afterDiscount + $vat, 2);

            $out = [
                'Kalem Sayısı' => count($items),
                'Ek Giderler (₺)' => $extra,
                'İndirim (₺)' => $discount,
                'KDV (₺)' => $vat,
                'Genel Toplam Ulaşım (₺)' => $grandTotal,
                'Kişi Başı Ortalama (₺)' => $totalParticipants > 0 ? round($grandTotal / $totalParticipants, 2) : 0.0,
            ];
            foreach ($byType as $lbl => $amt) {
                $out["Tür · {$lbl} (₺)"] = $amt;
            }

            return $out;
        }

        if ($op === 'etkinlik_butce') {
            $meal = $n('meal_total', 0);
            $transport = $n('transport_total', 0);
            $trainer = $n('trainer_cost', 0);
            $accommodation = $n('accommodation_cost', 0);
            $venue = $n('venue_cost', 0);
            $equipment = $n('equipment_cost', 0);
            $stationery = $n('stationery_cost', 0);
            $other = $n('other_cost', 0);
            $participants = (int) $n('participants', 1, false);

            $otherSum = round($trainer + $accommodation + $venue + $equipment + $stationery + $other, 2);
            $grandTotal = round($meal + $transport + $otherSum, 2);

            return [
                'Toplam Yemek Maliyeti (₺)' => $meal,
                'Toplam Ulaşım Maliyeti (₺)' => $transport,
                'Diğer Giderler Toplamı (₺)' => $otherSum,
                'Genel Etkinlik Bütçesi (₺)' => $grandTotal,
                'Katılımcı Sayısı' => $participants,
                'Kişi Başı Etkinlik Maliyeti (₺)' => round($grandTotal / $participants, 2),
            ];
        }

        $capacity = max(1, $n('capacity', 1));
        $registered = $n('registered', 0);
        $attended = $n('attended', 0);
        $hours = $n('duration_hours', 0);
        $hourlyRate = $n('trainer_hourly_rate', 0);
        $otherCost = $n('other_cost', 0);
        $trainerCost = round($hours * $hourlyRate, 2);
        $totalCost = round($trainerCost + $otherCost, 2);

        return [
            'Kontenjan Doluluk (%)' => round(($registered / $capacity) * 100, 2),
            'Katılım Oranı (%)' => $registered > 0 ? round(($attended / $registered) * 100, 2) : 0.0,
            'Eğitmen Maliyeti (₺)' => $trainerCost,
            'Toplam Etkinlik Maliyeti (₺)' => $totalCost,
            'Katılımcı Başına Maliyet (₺)' => $attended > 0 ? round($totalCost / $attended, 2) : 0.0,
        ];
    }

    private function computeAsset(string $op, array $in): array
    {
        $n = fn (string $k, float $def = 0) => isset($in[$k]) && $in[$k] !== '' ? SafeMathEvaluator::parseTurkishNumber($in[$k]) : $def;

        if ($op === 'garanti_kalan') {
            $start = ! empty($in['warranty_start_date']) ? Carbon::parse($in['warranty_start_date']) : null;
            $months = (int) $n('warranty_months', 24);
            $end = ! empty($in['warranty_end_date'])
                ? Carbon::parse($in['warranty_end_date'])
                : ($start ? $start->copy()->addMonths($months) : throw new \InvalidArgumentException('Garanti başlangıç veya bitiş tarihi girilmelidir.'));
            $remaining = (int) Carbon::today()->diffInDays($end, false);
            $status = $remaining < 0 ? 'Süresi Dolmuş' : ($remaining <= 30 ? 'Süresi Yaklaşıyor' : 'Aktif');

            return [
                'Garanti Bitiş Tarihi' => $end->format('d.m.Y'),
                'Kalan Gün' => $remaining,
                'Garanti Durumu' => $status,
            ];
        }

        $qty = max(1, $n('quantity', 1));
        $unit = $n('unit_price', 0);
        $total = round($qty * $unit, 2);

        return [
            'Adet' => $qty,
            'Birim Maliyet (₺)' => $unit,
            'Toplam Demirbaş Değeri (₺)' => $total,
        ];
    }
}
