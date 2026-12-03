<?php

namespace App\Services\Certificates;

use setasign\Fpdi\Tfpdf\Fpdi;

/**
 * resources/certificates/template.pdf (designer ka certificate, naam/course/ID/date ka text nikala hua)
 * par user ka data likhta hai. Coordinates PDF points mein hain (page 768 x 511.5, top-left se).
 * Design ke original text ki jagah, size, rang aur spacing yahan copy ki gayi hain.
 */
class CertificatePdf extends Fpdi
{
    private const PAGE_CENTER_X = 384;

    // Design ke CMYK rang
    private const COLOR_HEADING = '0.966 0.867 0.473 0.624 k'; // naam
    private const COLOR_TEXT    = '0.954 0.866 0.48 0.625 k';  // paragraph, ID, date

    public static function render(string $name, string $course, string $certificateNo, string $issueDate): string
    {
        if (!defined('_SYSTEM_TTFONTS')) {
            define('_SYSTEM_TTFONTS', resource_path('certificates/fonts') . DIRECTORY_SEPARATOR);
        }

        $pdf = new self('L', 'pt');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetTitle('Course Certificate - ' . $course, true);
        $pdf->SetCreator('ChiCann Crypto Academy', true);

        $pdf->AddFont('Montserrat', 'B', 'Montserrat-Bold.ttf', true);
        $pdf->AddFont('Inter', '', 'Inter-Regular.ttf', true);
        $pdf->AddFont('Inter', 'B', 'Inter-SemiBold.ttf', true);

        $pdf->setSourceFile(resource_path('certificates/template.pdf'));
        $tpl = $pdf->importPage(1);
        $size = $pdf->getTemplateSize($tpl);
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($tpl);

        // Naam: Montserrat Bold 49.2pt, 91.4% chaurai. Lamba naam ho to chhota.
        $pdf->centeredLine([['Montserrat', 'B', $name]], 250.47, 49.2, 91.4, -0.027, self::COLOR_HEADING, 600, 24);

        // Paragraph (Inter 16.2pt): pehli line mein course ka naam
        $academy = ['Inter', 'B', 'ChiCann Crypto Academy'];
        $lines = [
            [['Inter', '', 'has successfully completed '], ['Inter', 'B', $course], ['Inter', '', ' at '], $academy],
            [['Inter', '', 'and demonstrated a strong understanding of cryptocurrency,']],
            [['Inter', '', 'security, and blockchain fundamentals.']],
        ];
        if ($pdf->lineWidth($lines[0], 16.2, 100.7, -0.015) > 640) {
            // Lamba course naam: "at ChiCann..." doosri line mein, taake sirf course wali line chhoti ho
            $lines = [
                [['Inter', '', 'has successfully completed '], ['Inter', 'B', $course]],
                [['Inter', '', 'at '], $academy, ['Inter', '', ' and demonstrated a strong understanding of']],
                [['Inter', '', 'cryptocurrency, security, and blockchain fundamentals.']],
            ];
        }
        foreach ([291.79, 312.26, 332.72] as $i => $baseline) {
            $pdf->centeredLine($lines[$i], $baseline, 16.2, 100.7, -0.015, self::COLOR_TEXT, 640, 9);
        }

        // Certificate ID aur Issue Date (labels design mein hain, sirf value)
        $pdf->writeSegments([['Inter', 'B', $certificateNo]], 609.15, 392.25, 12.57, 98.9, -0.009, self::COLOR_TEXT);
        $pdf->writeSegments([['Inter', 'B', $issueDate]], 609.15, 413.8, 12.57, 98.9, -0.009, self::COLOR_TEXT);

        return $pdf->Output('S');
    }

    /**
     * Ek line (kai font segments) page ke center mein. Width $maxWidth se zyada ho to font chhota.
     * $tracking design ka Tc hai (font size ke hisaab se), $scale horizontal % (Tz).
     */
    private function centeredLine(array $segments, float $baseline, float $size, float $scale, float $tracking, string $color, float $maxWidth, float $minSize): void
    {
        $width = $this->lineWidth($segments, $size, $scale, $tracking);
        if ($width > $maxWidth) {
            $size = max($minSize, $size * $maxWidth / $width);
            $width = $this->lineWidth($segments, $size, $scale, $tracking);
        }

        $this->writeSegments($segments, self::PAGE_CENTER_X - $width / 2, $baseline, $size, $scale, $tracking, $color);
    }

    private function writeSegments(array $segments, float $x, float $baseline, float $size, float $scale, float $tracking, string $color): void
    {
        // Tz (horizontal scale) aur Tc (letter spacing) tFPDF mein nahi, PDF operator seedha.
        // q/Q nahi: tFPDF current font yaad rakhta hai, Q us ko chupke se badal deta.
        $this->_out(sprintf('%s %.3F Tz %.3F Tc', $color, $scale, $tracking * $size));
        foreach ($segments as [$family, $style, $text]) {
            $this->SetFont($family, $style, $size);
            $this->Text($x, $baseline, $text);
            $x += $this->segmentWidth($text, $scale, $tracking * $size);
        }
        $this->_out('100 Tz 0 Tc');
    }

    private function lineWidth(array $segments, float $size, float $scale, float $tracking): float
    {
        $width = 0;
        foreach ($segments as [$family, $style, $text]) {
            $this->SetFont($family, $style, $size);
            $width += $this->segmentWidth($text, $scale, $tracking * $size);
        }

        return $width;
    }

    private function segmentWidth(string $text, float $scale, float $charSpacing): float
    {
        return ($this->GetStringWidth($text) + $charSpacing * mb_strlen($text)) * $scale / 100;
    }
}
