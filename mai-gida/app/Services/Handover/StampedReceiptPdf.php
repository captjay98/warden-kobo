<?php

declare(strict_types=1);

namespace App\Services\Handover;

/**
 * A small, dependency-free stamped PDF (MG-R7.5). A real tenancy receipt is one page of plain facts —
 * property, parties, masked payout account, amounts in Naira, the deed fingerprint and the outcome —
 * with the MaiGida stamp across it, so there is no reason to pull a PDF engine into the app.
 *
 * Base-14 Helvetica with Windows-1252, so the naira sign is written `NGN` (the base-14 fonts have no
 * ₦ glyph) while the tenant sees Naira, never kobo (R4.3). Everything is deterministic: the same
 * letting always produces the same bytes.
 */
final class StampedReceiptPdf
{
    private const PAGE_W = 595;

    private const PAGE_H = 842;

    private const LEFT = 60;

    private const VALUE_X = 270;

    /**
     * @param  string  $title  the document title line
     * @param  string  $subtitle  the app line above it
     * @param  string  $serial  the receipt serial, printed in the header and the footer
     * @param  list<array{0: string, 1: string}>  $rows  label/value pairs
     * @param  list<string>  $notes  small print under the rows
     * @param  list<string>  $stampLines  the lines inside the stamp
     */
    public static function make(
        string $subtitle,
        string $title,
        string $serial,
        array $rows,
        array $notes,
        array $stampLines,
    ): string {
        $content = self::content($subtitle, $title, $serial, $rows, $notes, $stampLines);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_W.' '.self::PAGE_H.'] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>',
            4 => '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n".'0000000000 65535 f '."\n";
        foreach ($objects as $number => $_) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }
        $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n".'startxref'."\n".$xref."\n".'%%EOF';

        return $pdf;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     * @param  list<string>  $notes
     * @param  list<string>  $stampLines
     */
    private static function content(string $subtitle, string $title, string $serial, array $rows, array $notes, array $stampLines): string
    {
        $out = self::text('F1', 9, 0.35, self::LEFT, 802, self::enc($subtitle));
        $out .= self::text('F2', 20, 0.1, self::LEFT, 774, self::enc($title));
        $out .= "0.15 0.09 0.05 RG 1 w\n".self::LEFT.' 764 m '.(self::PAGE_W - self::LEFT)." 764 l S\n";
        $out .= self::text('F1', 9, 0.35, self::LEFT, 748, self::enc('Receipt '.$serial));

        $y = 716;
        foreach ($rows as [$label, $value]) {
            $out .= self::text('F1', 10, 0.35, self::LEFT, $y, self::enc($label));
            $out .= self::text('F2', 10, 0.1, self::VALUE_X, $y, self::enc($value));
            $out .= "0.85 0.82 0.78 RG 0.5 w\n".self::LEFT.' '.($y - 6).' m '.(self::PAGE_W - self::LEFT).' '.($y - 6)." l S\n";
            $y -= 24;
        }

        $out .= self::stamp($stampLines);

        $noteY = 128;
        foreach ($notes as $note) {
            $out .= self::text('F1', 8.5, 0.42, self::LEFT, $noteY, self::enc($note));
            $noteY -= 14;
        }

        $out .= self::text('F1', 8, 0.45, self::LEFT, 60, self::enc('MaiGida holds annual rent in escrow and pays out only on the tenant\'s own code or a person\'s decision.'));
        $out .= self::text('F1', 8, 0.45, self::LEFT, 46, self::enc('Live Naira custody operates through a CBN-licensed bank / trustee FBO partner. In sandbox mode zero real money moves.'));

        return $out;
    }

    /** The stamp: a double-ruled box with the outcome set at an angle across it. */
    private static function stamp(array $lines): string
    {
        $out = "q\n0.706 0.137 0.094 RG\n1.2 w\n330 250 205 104 re S\n0.5 w\n337 257 191 90 re S\n";
        $out .= "0.706 0.137 0.094 rg\nBT\n/F2 15 Tf\n0.94 0.34 -0.34 0.94 352 306 Tm\n(".self::esc($lines[0] ?? '').") Tj\nET\n";
        $out .= "BT\n/F1 10 Tf\n0.94 0.34 -0.34 0.94 356 292 Tm\n(".self::esc($lines[1] ?? '').") Tj\nET\n";
        $out .= "BT\n/F1 8 Tf\n0.94 0.34 -0.34 0.94 360 280 Tm\n(".self::esc($lines[2] ?? '').") Tj\nET\n";
        $out .= "Q\n";

        return $out;
    }

    private static function text(string $font, float $size, float $grey, float $x, float $y, string $text): string
    {
        return sprintf(
            "q %s %s %s rg BT /%s %s Tf %s %s Td (%s) Tj ET Q\n",
            $grey, $grey, $grey, $font, $size, $x, $y, self::esc($text),
        );
    }

    /** A PDF literal string: backslashes and parentheses escaped, nothing else interpreted. */
    private static function esc(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $text);
    }

    /** The base-14 fonts have no ₦ glyph, so Naira is written `NGN`; Windows-1252 keeps the mask bullets (0x95). */
    private static function enc(string $text): string
    {
        return (string) mb_convert_encoding(str_replace('₦', 'NGN ', $text), 'Windows-1252', 'UTF-8');
    }
}
