<?php

namespace App\Filament\Erp;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Throwable;

/** Tombol "Impor CSV" (format sama dengan ERP lama: pemisah titik koma, baris pertama = judul kolom). */
class CsvImport
{
    /** Baca CSV → array baris berkunci judul kolom (huruf kecil). Pemisah ; atau , dideteksi otomatis. */
    public static function rows(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $lines = preg_split('/\R/', trim($text));
        if (! $lines || $lines[0] === '') {
            return [];
        }
        $sep = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $head = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines), $sep, '"', ''));
        $out = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $sep, '"', '');
            $row = [];
            foreach ($head as $i => $h) {
                $row[$h] = trim((string) ($cells[$i] ?? ''));
            }
            $out[] = $row;
        }

        return $out;
    }

    /** @param  Closure(array): bool  $import  simpan satu baris; kembalikan false bila dilewati */
    public static function action(string $template, Closure $import): Action
    {
        return Action::make('import')->label('Impor CSV')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
            ->modalHeading('Impor dari file CSV')
            ->modalDescription(new HtmlString('Baris pertama berisi judul kolom, pemisah titik koma (;). Contoh:<br><code style="font-size:12px">'.e($template).'</code>'))
            ->modalSubmitActionLabel('Impor')
            ->schema([
                FileUpload::make('file')->label('File CSV')->disk('local')->directory('impor')->required()
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/csv'])->maxSize(2048),
            ])
            ->action(function (array $data) use ($import) {
                $disk = Storage::disk('local');
                $ok = 0;
                $skip = 0;
                try {
                    foreach (self::rows($disk->path($data['file'])) as $row) {
                        try {
                            $import($row) ? $ok++ : $skip++;
                        } catch (Throwable) {
                            $skip++;
                        }
                    }
                } finally {
                    $disk->delete($data['file']);
                }
                Notification::make()->success()->title($ok.' baris diimpor')->body($skip ? $skip.' baris dilewati (kosong / dobel / tidak lengkap).' : null)->send();
            });
    }

    /** Angka dari teks "85.000" / "Rp85,000". */
    public static function int(?string $v): int
    {
        return (int) preg_replace('/\D/', '', (string) $v);
    }

    /** Tanggal dd/mm/yyyy atau yyyy-mm-dd → yyyy-mm-dd. */
    public static function date(?string $v): ?string
    {
        $v = trim((string) $v);
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $v, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
