<?php

namespace App\Services\Calculator;

/**
 * Güvenli özyinelemeli matematiksel ifade değerlendirici.
 * KESİNLİKLE eval() veya dinamik kod çalıştırma kullanmaz.
 * Destekler: +, -, *, /, ^, %, sqrt(...), parantez, Türkçe ondalık virgül.
 */
class SafeMathEvaluator
{
    private array $tokens = [];

    private int $pos = 0;

    public static function parseTurkishNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $s = trim((string) $value);
        $s = str_replace(['₺', 'TL', 'tl', ' ', "\u{00A0}"], '', $s);
        if ($s === '') {
            throw new \InvalidArgumentException('Sayısal değer boş olamaz.');
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }
        if (! is_numeric($s)) {
            throw new \InvalidArgumentException("Geçersiz sayı formatı: {$value}");
        }

        return (float) $s;
    }

    public function evaluate(string $expression): float
    {
        $expr = trim($expression);
        if ($expr === '' || strlen($expr) > 250) {
            throw new \InvalidArgumentException('İfade boş veya çok uzun (maks. 250 karakter).');
        }

        // Türkçe ondalık virgülü noktaya çevir, boşlukları temizle
        $expr = str_replace(',', '.', $expr);

        // Yalnızca güvenli matematiksel karakterlere izin ver
        if (! preg_match('/^[0-9\.\+\-\*\/\^\(\)\%\s]+$|^(?:[0-9\.\+\-\*\/\^\(\)\%\s]|sqrt)+$/i', $expr)) {
            throw new \InvalidArgumentException('Güvenlik kontrolü: İfade yalnızca sayı, operatör (+ - * / ^ %), parantez ve sqrt() içerebilir.');
        }

        $this->tokens = $this->tokenize($expr);
        $this->pos = 0;

        $result = $this->parseAddSub();
        if ($this->pos < count($this->tokens)) {
            throw new \InvalidArgumentException('İfade sözdizimi hatalı.');
        }
        if (! is_finite($result)) {
            throw new \InvalidArgumentException('Matematiksel sonuç tanımsız veya sonsuz.');
        }

        return round($result, 6);
    }

    private function tokenize(string $expr): array
    {
        preg_match_all('/sqrt|\d+(?:\.\d+)?|[\+\-\*\/\^\(\)\%]/i', $expr, $m);
        $joined = implode('', $m[0]);
        $stripped = preg_replace('/\s+/', '', $expr);
        if (strtolower($joined) !== strtolower((string) $stripped)) {
            throw new \InvalidArgumentException('İfadede geçersiz karakter veya fonksiyon tespit edildi.');
        }

        return array_map('strtolower', $m[0]);
    }

    private function parseAddSub(): float
    {
        $left = $this->parseMulDiv();
        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos], ['+', '-'], true)) {
            $op = $this->tokens[$this->pos++];
            $right = $this->parseMulDiv();
            $left = $op === '+' ? $left + $right : $left - $right;
        }

        return $left;
    }

    private function parseMulDiv(): float
    {
        $left = $this->parsePower();
        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos], ['*', '/'], true)) {
            $op = $this->tokens[$this->pos++];
            $right = $this->parsePower();
            if ($op === '/') {
                if (abs($right) < 1e-12) {
                    throw new \InvalidArgumentException('Sıfıra bölme hatası.');
                }
                $left /= $right;
            } else {
                $left *= $right;
            }
        }

        return $left;
    }

    private function parsePower(): float
    {
        $base = $this->parseUnary();
        if ($this->pos < count($this->tokens) && $this->tokens[$this->pos] === '^') {
            $this->pos++;
            $exp = $this->parsePower();
            if ($exp > 100 || $exp < -100) {
                throw new \InvalidArgumentException('Üs değeri izin verilen aralığın dışında.');
            }

            return $base ** $exp;
        }

        return $base;
    }

    private function parseUnary(): float
    {
        if ($this->pos < count($this->tokens) && $this->tokens[$this->pos] === '-') {
            $this->pos++;

            return -$this->parseUnary();
        }
        if ($this->pos < count($this->tokens) && $this->tokens[$this->pos] === '+') {
            $this->pos++;

            return $this->parseUnary();
        }

        return $this->parsePostfix();
    }

    private function parsePostfix(): float
    {
        $val = $this->parsePrimary();
        while ($this->pos < count($this->tokens) && $this->tokens[$this->pos] === '%') {
            $this->pos++;
            $val /= 100.0;
        }

        return $val;
    }

    private function parsePrimary(): float
    {
        if ($this->pos >= count($this->tokens)) {
            throw new \InvalidArgumentException('Eksik matematiksel ifade.');
        }
        $tok = $this->tokens[$this->pos];

        if ($tok === 'sqrt') {
            $this->pos++;
            if (($this->tokens[$this->pos] ?? null) !== '(') {
                throw new \InvalidArgumentException('sqrt fonksiyonu parantez ile kullanılmalıdır: sqrt(16)');
            }
            $this->pos++;
            $arg = $this->parseAddSub();
            if (($this->tokens[$this->pos] ?? null) !== ')') {
                throw new \InvalidArgumentException('Kapanmamış parantez.');
            }
            $this->pos++;
            if ($arg < 0) {
                throw new \InvalidArgumentException('Negatif sayının karekökü alınamaz.');
            }

            return sqrt($arg);
        }

        if ($tok === '(') {
            $this->pos++;
            $val = $this->parseAddSub();
            if (($this->tokens[$this->pos] ?? null) !== ')') {
                throw new \InvalidArgumentException('Kapanmamış parantez.');
            }
            $this->pos++;

            return $val;
        }

        if (is_numeric($tok)) {
            $this->pos++;

            return (float) $tok;
        }

        throw new \InvalidArgumentException("Beklenmeyen ifade öğesi: {$tok}");
    }
}
