<?php

namespace App\Support;

use App\Models\Setting;
use NumberFormatter;

// Helpers of the printed government forms (PR, PO, IAR and RIS).
class PrintForm
{
    // Paper sizes: label, width and height in mm.
    public const PAPERS = [
        'a4'     => ['A4 (210 × 297 mm)', 210, 297],
        'letter' => ['Letter / Short (8.5 × 11 in)', 215.9, 279.4],
        'folio'  => ['Folio / Long (8.5 × 13 in)', 215.9, 330.2],
        'legal'  => ['Legal (8.5 × 14 in)', 215.9, 355.6],
    ];

    // Units of a custom paper size: mm in one unit, smallest and largest side.
    public const UNITS = [
        'in' => [25.4, 4, 20],
        'mm' => [1, 100, 508],
    ];

    // Page margins in mm: both sides together, top and bottom together.
    private const MARGIN_W = 24;
    private const MARGIN_H = 17;

    // Smallest space in mm that holds a form at full size. Smaller paper shrinks the form.
    private const FORM_W           = 186;
    private const FORM_H           = 262;
    private const FORM_W_LANDSCAPE = 255;

    // A form is not shrunk below this to fit the height; it continues on the next page.
    private const SMALLEST_ZOOM = 0.6;

    // Gets the width and height in mm of the paper chosen in Settings.
    public static function paper(): array
    {
        $size = Setting::get('paper_size');

        if ($size === 'custom') {
            [$mm] = self::UNITS[Setting::get('paper_unit')] ?? self::UNITS['in'];

            return [round(Setting::get('paper_width') * $mm, 2), round(Setting::get('paper_height') * $mm, 2)];
        }

        return array_slice(self::PAPERS[$size] ?? self::PAPERS['a4'], 1);
    }

    // Tells if the paper is too short for a whole form on one page.
    public static function isShort(): bool
    {
        return (self::paper()[1] - self::MARGIN_H) / self::FORM_H < self::SMALLEST_ZOOM;
    }

    // Gets the number of item rows of a form; short paper gets only a few blank ones.
    public static function rows(int $rows): int
    {
        return self::isShort() ? min($rows, 5) : $rows;
    }

    // Gets the page of a form in mm: paper size, size of the form and how much it is shrunk.
    public static function page(bool $landscape = false): array
    {
        [$width, $height] = self::paper();
        if ($landscape) {
            [$width, $height] = [max($width, $height), min($width, $height)];
        }

        $formW = $width - self::MARGIN_W;
        $formH = $height - self::MARGIN_H;
        $zoom  = min(1, $formW / ($landscape ? self::FORM_W_LANDSCAPE : self::FORM_W));
        if (!$landscape && !self::isShort()) {
            $zoom = min($zoom, $formH / self::FORM_H);
        }

        return [
            'width' => $width, 'height' => $height, 'zoom' => round($zoom, 4),
            'form_width' => round($formW / $zoom, 2), 'form_height' => round($formH / $zoom, 2),
        ];
    }

    // Counts the lines a text takes in a column that fits about $width letters.
    public static function lines(?string $text, int $width): int
    {
        return max(1, (int) ceil(mb_strlen((string) $text) / $width));
    }

    // Writes an amount; zero is a dash, like the paper forms.
    public static function money(mixed $amount): string
    {
        return (float) $amount > 0 ? number_format((float) $amount, 2) : '-';
    }

    // Writes an amount in words, e.g. "Seven Thousand Three Hundred Fifty Pesos and 50/100 Only".
    public static function inWords(mixed $amount): string
    {
        $cents = (int) round((float) $amount * 100);
        if ($cents <= 0) {
            return '';
        }

        $pesos = intdiv($cents, 100);
        $words = ucwords((new NumberFormatter('en_US', NumberFormatter::SPELLOUT))->format($pesos), ' -');

        return $words . ($pesos === 1 ? ' Peso' : ' Pesos') . ($cents % 100 ? sprintf(' and %02d/100', $cents % 100) : '') . ' Only';
    }
}
