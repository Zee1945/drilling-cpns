<?php

namespace App\Questions;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;
use ZipArchive;

/** Membaca .xlsx, atau .zip berisi soal.xlsx dan folder images. */
class ExcelReader
{
    private const MAX_ROWS = 1000;

    private const MAX_ENTRIES = 8000;

    private const MAX_UNZIPPED = 200 * 1024 * 1024;

    /** @var list<string> */
    private array $temporary = [];

    public function __destruct()
    {
        foreach ($this->temporary as $file) {
            @unlink($file); // hanya file sementara buatan kelas ini
        }
    }

    /** @return array<int, QuestionDraft> nomor baris Excel => soal */
    public function read(string $path, bool $zip): array
    {
        $images = [];
        if ($zip) {
            [$path, $images] = $this->unpack($path);
        }

        return $this->sheet($path, fn (string $name) => $images[strtolower($name)] ?? null);
    }

    /** @return array{string, array<string, string>} */
    private function unpack(string $path): array
    {
        $zip = $this->open($path);
        $xlsx = $root = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#\A(?!__MACOSX)(?:[^/]+/)?soal\.xlsx\z#i', $name)) {
                $xlsx = $i;
                $root = substr($name, 0, -strlen('soal.xlsx'));
                break;
            }
        }
        if ($xlsx === null) {
            throw new UnreadableFile('ZIP harus berisi file soal.xlsx.');
        }

        $images = [];
        $prefix = $root.'images/';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $base = str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : '';
            if ($base !== '' && ! str_contains($base, '/')) {
                // Baca satu byte lebih dari batas, supaya gambar terlalu besar tetap ditolak.
                $images[strtolower($base)] = $this->extract($zip, $i, QuestionImporter::MAX_IMAGE_BYTES + 1);
            }
        }
        $sheet = $this->extract($zip, $xlsx, self::MAX_UNZIPPED);
        $zip->close();

        return [$sheet, $images];
    }

    private function open(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new UnreadableFile('File rusak atau bukan format yang benar.');
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        if ($zip->numFiles > self::MAX_ENTRIES || $size > self::MAX_UNZIPPED) {
            throw new UnreadableFile('Isi file terlalu besar.');
        }

        return $zip;
    }

    private function extract(ZipArchive $zip, int $index, int $limit): string
    {
        $in = $zip->getStreamIndex($index);
        if (! $in) {
            throw new UnreadableFile('Isi ZIP tidak bisa dibaca.');
        }
        $this->temporary[] = $file = tempnam(sys_get_temp_dir(), 'soal');
        $out = fopen($file, 'wb');
        stream_copy_to_stream($in, $out, $limit);
        fclose($out);
        fclose($in);

        return $file;
    }

    /** @return array<int, QuestionDraft> */
    private function sheet(string $path, callable $findImage): array
    {
        $this->open($path)->close(); // tolak isi xlsx yang terlalu besar
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadEmptyCells(false);
            $reader->setLoadSheetsOnly([$reader->listWorksheetNames($path)[0]]);
            $sheet = $reader->load($path)->getSheet(0);
        } catch (Throwable) {
            throw new UnreadableFile('Excel tidak bisa dibaca. Simpan ulang sebagai .xlsx.');
        }
        if (count($sheet->getDrawingCollection()) > 0) {
            throw new UnreadableFile('Gambar tidak boleh ditempel di Excel. Pakai ZIP berisi soal.xlsx dan folder images.');
        }

        $headers = $rows = [];
        foreach ($sheet->getRowIterator() as $row) {
            $values = [];
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(true);
            foreach ($cells as $cell) {
                // Rumus tidak dihitung. Angka memakai bentuk yang terlihat, misalnya 25%.
                $numeric = $cell->getDataType() === DataType::TYPE_NUMERIC;
                if ($numeric && ($headers[$cell->getColumn()] ?? '') === 'tanggal_soal' && Date::isDateTime($cell)) {
                    $values[$cell->getColumn()] = Date::excelToDateTimeObject($cell->getValue())->format('Y-m-d');

                    continue;
                }
                $values[$cell->getColumn()] = trim($numeric ? $cell->getFormattedValue() : (string) $cell->getValue());
            }
            if ($headers === []) {
                $headers = $this->headers($values);

                continue;
            }
            if (implode('', $values) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                throw new UnreadableFile('Maksimal '.self::MAX_ROWS.' soal dalam satu file.');
            }
            $data = [];
            foreach ($headers as $column => $header) {
                $data[$header] = $values[$column] ?? '';
            }
            $rows[$row->getRowIndex()] = QuestionDraft::fromRow($data, $findImage);
        }
        if (! $rows) {
            throw new UnreadableFile('Tidak ada soal di dalam file.');
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function headers(array $values): array
    {
        $headers = array_filter(array_map(strtolower(...), $values), fn ($h) => $h !== '');
        if (count($headers) !== count(array_unique($headers))) {
            throw new UnreadableFile('Ada nama kolom yang kembar.');
        }
        $missing = array_diff(['kode', 'sub_materi', 'kesulitan', 'soal', 'pembahasan'], $headers);
        if ($missing) {
            throw new UnreadableFile('Kolom tidak ditemukan: '.implode(', ', $missing).'. Pakai template.');
        }

        return $headers;
    }
}
