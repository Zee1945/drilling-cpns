<?php

namespace App\Questions;

use App\Models\Topic;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelTemplate
{
    public function write(string $target): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Soal');
        $columns = QuestionDraft::columns();
        $sheet->fromArray($columns);
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getStyle("A2:{$last}1001")->getNumberFormat()->setFormatCode('@'); // semua sel berupa teks
        $sheet->freezePane('B2');
        foreach ($columns as $i => $column) {
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth(in_array($column, ['soal', 'pembahasan'], true) ? 50 : 20);
        }

        $topics = Topic::with('subject')->orderBy('subject_id')->orderBy('position')->get();
        $help = $book->createSheet()->setTitle('Petunjuk');
        $help->fromArray([['sub_materi', 'tes'], ...$topics->map(fn ($t) => [$t->slug, $t->subject->code])->all()]);
        $help->fromArray(array_map(fn ($x) => [$x], [
            'Isi soal di lembar Soal. Satu baris untuk satu soal.',
            'Kesulitan: mudah, sedang, atau sulit.',
            'Tanggal soal: misalnya 2026-12-31 atau 31/12/2026. Boleh kosong, nanti memakai tanggal hari ini.',
            'TWK dan TIU: isi kunci dengan A sampai E. Kosongkan skor.',
            'TKP: isi skor_a sampai skor_e dengan 1 sampai 5, tidak boleh kembar. Kosongkan kunci.',
            'Gambar: tulis nama file, misalnya deret1.png, lalu isi deskripsinya.',
            'Jika ada gambar, unggah ZIP berisi soal.xlsx dan folder images.',
            'Jangan tempel gambar di dalam sel.',
            'Rumus: tulis di antara \( dan \), misalnya \(\frac{1}{2}\).',
        ]), null, 'D1');
        $help->getColumnDimension('A')->setWidth(28);
        $help->getColumnDimension('D')->setWidth(90);

        $this->dropdown($sheet, 'B2:B1001', 'Petunjuk!$A$2:$A$'.($topics->count() + 1));
        $this->dropdown($sheet, 'C2:C1001', '"mudah,sedang,sulit"');
        (new Xlsx($book))->save($target);
    }

    private function dropdown(Worksheet $sheet, string $range, string $list): void
    {
        $sheet->setDataValidation($range, (new DataValidation)
            ->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setFormula1($list));
    }
}
