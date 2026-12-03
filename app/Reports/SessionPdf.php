<?php

namespace App\Reports;

use App\Models\PracticeSession;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/** Laporan PDF berupa teks, supaya bisa disalin dan dibaca AI. */
class SessionPdf
{
    public static function make(PracticeSession $session, User $user): string
    {
        $pdf = self::blank('Laporan latihan SKD CPNS - '.$session->settings['title']);
        $pdf->WriteHTML(view('pdf.summary', ['session' => $session, 'user' => $user, 'report' => SessionReport::make($session)])->render());

        // Ditulis per soal supaya latihan 110 soal tidak melewati batas panjang HTML.
        foreach ($session->items()->get() as $item) {
            $pdf->WriteHTML(view('pdf.question', ['item' => $item, 's' => $item->snapshot, 'image' => self::imagePath(...), 'label' => "Soal {$item->position}"])->render());
        }

        return $pdf->OutputBinaryData();
    }

    /** @param  array<string, mixed>  $report  dari CombinedReport::make() */
    public static function combined(array $report, User $user): string
    {
        $pdf = self::blank('Laporan gabungan SKD CPNS');
        $pdf->WriteHTML(view('pdf.combined', ['report' => $report, 'user' => $user])->render());
        foreach ($report['mistakes'] as $n => $m) {
            $pdf->WriteHTML(view('pdf.question', ['item' => $m['item'], 's' => $m['item']->snapshot, 'image' => self::imagePath(...),
                'label' => 'Soal salah '.($n + 1)." (salah {$m['wrong']} kali)"])->render());
        }

        return $pdf->OutputBinaryData();
    }

    private static function blank(string $title): Mpdf
    {
        $temp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temp);
        set_time_limit(90);

        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $temp, 'default_font' => 'dejavusans', 'default_font_size' => 9,
            'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 18]);
        $pdf->SetTitle($title);
        $pdf->SetHTMLFooter('<div style="text-align:center;font-size:8pt;color:#555">Halaman {PAGENO} dari {nbpg}</div>');

        return $pdf;
    }

    /** @param  array{url: string, description: string}|null  $image */
    private static function imagePath(?array $image): ?string
    {
        $path = $image ? 'questions/'.basename($image['url']) : null;

        return $path && Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null;
    }
}
