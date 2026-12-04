<?php

namespace App\Support;

use Dompdf\Canvas;
use Dompdf\Dompdf;

class ReportPdf
{
    private const MARGIN = 40;

    private const WIDTH = 515;

    private const BOTTOM = 772;

    private const INK = [0.15, 0.21, 0.16];

    private const OLIVE = [0.33, 0.40, 0.32];

    private const BORDER = [0.87, 0.86, 0.82];

    private Canvas $canvas;

    private string $font;

    private string $bold;

    private int $y;

    public function __construct(private readonly string $period, private readonly string $generated)
    {
        $document = new Dompdf;
        $document->setPaper('A4');
        $document->loadHtml('<html lang="id"><body></body></html>');
        $document->render();

        $this->canvas = $document->getCanvas();
        $this->font = $document->getFontMetrics()->getFont('Helvetica', 'normal');
        $this->bold = $document->getFontMetrics()->getFont('Helvetica', 'bold');
        $this->header();
    }

    public function table(string $title, array $headers, array $widths, iterable $rows): void
    {
        $this->ensureSpace(75);
        $this->sectionHeading($title, $headers, $widths);
        $hasRows = false;

        foreach ($rows as $row) {
            if ($this->ensureSpace(23)) {
                $this->sectionHeading($title, $headers, $widths);
            }

            $x = self::MARGIN;
            foreach ($row as $column => $cell) {
                $this->text($x + 6, $this->y + 5, (string) $cell, 8);
                $x += $widths[$column];
            }
            $this->y += 21;
            $this->line($this->y);
            $hasRows = true;
        }

        if (! $hasRows) {
            $this->text(self::MARGIN + 6, $this->y + 5, 'Tidak ada transaksi pada periode ini.', 8);
            $this->y += 21;
        }

        $this->y += 17;
    }

    public function total(string $label, string $amount): void
    {
        $this->ensureSpace(30);
        $this->line($this->y);
        $this->text(self::MARGIN, $this->y + 8, $label, 11, true);
        $this->text(self::MARGIN + 380, $this->y + 8, $amount, 11, true);
        $this->y += 25;
    }

    public function output(): string
    {
        $this->canvas->page_text(self::MARGIN, 807, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $this->font, 9, self::INK);

        return $this->canvas->output();
    }

    private function header(): void
    {
        $this->text(self::MARGIN, 30, 'CuciGo', 22, true, self::OLIVE);
        $this->text(self::MARGIN, 63, 'Laporan Transaksi Laundry', 15, true);
        $this->text(self::MARGIN, 87, 'Periode '.$this->period.' (WIB)', 9);
        $this->text(self::MARGIN, 101, 'Dibuat '.$this->generated.' WIB', 9);
        $this->line(119);
        $this->y = 135;
    }

    private function sectionHeading(string $title, array $headers, array $widths): void
    {
        $this->text(self::MARGIN, $this->y, $title, 11, true);
        $this->y += 18;
        $this->canvas->filled_rectangle(self::MARGIN, $this->y, self::WIDTH, 21, self::OLIVE);
        $x = self::MARGIN;

        foreach ($headers as $column => $header) {
            $this->text($x + 6, $this->y + 5, $header, 8, true, [1, 1, 1]);
            $x += $widths[$column];
        }

        $this->y += 21;
    }

    private function ensureSpace(int $height): bool
    {
        if ($this->y + $height <= self::BOTTOM) {
            return false;
        }

        $this->canvas->new_page();
        $this->header();

        return true;
    }

    private function text(int $x, int $y, string $value, int $size, bool $bold = false, array $color = self::INK): void
    {
        $this->canvas->text($x, $y, $value, $bold ? $this->bold : $this->font, $size, $color);
    }

    private function line(int $y): void
    {
        $this->canvas->line(self::MARGIN, $y, self::MARGIN + self::WIDTH, $y, self::BORDER, 0.6);
    }
}
