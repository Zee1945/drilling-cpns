<?php

namespace App\Questions;

use App\Models\Question;

/**
 * Soal yang belum disimpan. Form, Excel, dan seeder semuanya diubah ke bentuk ini.
 *
 * $images: slot => ['file' => lokasi file baru, atau null untuk memakai gambar lama, 'description' => teks]
 */
class QuestionDraft
{
    /**
     * @param  array<string, array{body: string, score: ?int}>  $options
     * @param  array<string, array{file: ?string, description: string}>  $images
     * @param  list<string>  $problems  masalah yang ditemukan saat membaca file
     */
    public function __construct(
        public string $code,
        public string $topic,
        public string $difficulty,
        public string $body,
        public array $options,
        public string $key,
        public string $explanation,
        public string $source,
        public array $images = [],
        public array $problems = [],
        public string $date = '', // kosong berarti hari ini, atau tanggal lama saat soal diubah
    ) {}

    /**
     * Kolom di Excel dan soal.json.
     *
     * @return list<string>
     */
    public static function columns(): array
    {
        $options = [];
        foreach (Question::LABELS as $l) {
            array_push($options, "opsi_$l", "gambar_$l", "deskripsi_$l");
        }

        return ['kode', 'sub_materi', 'kesulitan', 'tanggal_soal', 'soal', 'gambar_soal', 'deskripsi_soal', ...$options, 'kunci',
            ...array_map(fn ($l) => "skor_$l", Question::LABELS), 'pembahasan', 'gambar_pembahasan', 'deskripsi_pembahasan', 'sumber'];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  callable(string): ?string  $findImage  mencari lokasi gambar dari namanya
     */
    public static function fromRow(array $row, callable $findImage): self
    {
        $problems = [];
        $text = function (string $column) use ($row, &$problems): string {
            $value = $row[$column] ?? '';
            if (! is_scalar($value)) {
                $problems[] = "Kolom $column harus berupa teks.";

                return '';
            }

            return trim((string) $value);
        };

        foreach (array_diff(array_keys($row), self::columns()) as $unknown) {
            $problems[] = "Kolom $unknown tidak dikenal.";
        }

        $options = $images = [];
        foreach (Question::LABELS as $l) {
            $score = $text("skor_$l");
            $options[$l] = ['body' => $text("opsi_$l"), 'score' => ctype_digit($score) ? (int) $score : null];
        }

        foreach (Question::SLOTS as $slot) {
            $name = $text("gambar_$slot");
            if ($name === '') {
                continue;
            }
            $file = $findImage($name);
            if ($file === null) {
                $problems[] = "Gambar $name tidak ditemukan di folder images.";
            }
            $images[$slot] = ['file' => $file, 'description' => $text("deskripsi_$slot")];
        }

        return new self($text('kode'), $text('sub_materi'), strtolower($text('kesulitan')), $text('soal'), $options,
            strtolower($text('kunci')), $text('pembahasan'), $text('sumber'), $images, $problems, self::isoDate($text('tanggal_soal')));
    }

    /** Terima 2026-12-31 dan 31/12/2026. Bentuk lain dibiarkan supaya ditolak saat diperiksa. */
    private static function isoDate(string $value): string
    {
        return preg_match('#\A(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})\z#', $value, $m)
            ? sprintf('%s-%02d-%02d', $m[3], $m[2], $m[1]) : $value;
    }
}
