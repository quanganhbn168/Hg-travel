<?php

namespace App\Support;

use Illuminate\Support\Str;

class TourContent
{
    public static function sectionTypes(): array
    {
        return [
            'highlights' => 'Điểm nổi bật',
            'included' => 'Giá tour bao gồm',
            'excluded' => 'Giá tour không bao gồm',
            'visa' => 'Hồ sơ visa',
            'conditions' => 'Điều kiện đăng ký',
            'policy' => 'Chính sách',
            'notes' => 'Lưu ý',
            'pricing' => 'Thông tin giá bổ sung',
            'other' => 'Thông tin khác',
        ];
    }

    public static function lines(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\s*\|\s*|\R/u', (string) $value) ?: []), fn ($line) => $line !== ''));
    }

    public static function html(?string $value): string
    {
        if (! filled($value)) {
            return '';
        }

        $html = preg_match('/<\/?[a-z][^>]*>/i', $value) ? $value : '<p>'.nl2br(e($value)).'</p>';

        return self::demoteH1($html);
    }

    public static function demoteH1(string $html): string
    {
        return (string) preg_replace_callback(
            '/<h1(\b[^>]*)>(.*?)<\/h1>/is',
            static fn (array $matches): string => '<h2'.$matches[1].'>'.$matches[2].'</h2>',
            $html,
        );
    }

    public static function plainText(?string $value, int $limit = 0): string
    {
        if (! filled($value)) {
            return '';
        }

        $decoded = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = trim((string) preg_replace('/\s+/u', ' ', $decoded));

        if ($limit > 0 && $clean !== '') {
            return Str::limit($clean, $limit, '...');
        }

        return $clean;
    }
}
