<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Gambar soal hanya untuk pengguna yang sudah masuk. */
class ImageController extends Controller
{
    public function __invoke(string $file): StreamedResponse
    {
        $path = 'questions/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
