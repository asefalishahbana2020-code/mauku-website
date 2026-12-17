<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** File Excel (.xlsx) sederhana: beberapa sheet, baris pertama judul kolom (tebal). */
class Xlsx
{
    /** @param array<string, array{0: array, 1: iterable}> $sheets nama sheet => [judul kolom, baris] */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets) {
            $w = new Writer;
            $w->openToFile('php://output');
            $bold = (new Style)->setFontBold();
            $first = true;
            foreach ($sheets as $name => [$head, $rows]) {
                $sheet = $first ? $w->getCurrentSheet() : $w->addNewSheetAndMakeItCurrent();
                $sheet->setName(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $name), 0, 31));
                $first = false;
                $w->addRow(Row::fromValues($head, $bold));
                foreach ($rows as $r) {
                    $w->addRow(Row::fromValues(array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (is_string($v) && preg_match('/^(\d{4}-\d{2}-\d{2}) 00:00:00$/', $v, $m) ? $m[1] : $v), array_values($r))));
                }
            }
            $w->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
