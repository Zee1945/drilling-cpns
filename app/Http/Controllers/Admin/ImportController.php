<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportLog;
use App\Models\QuestionSeedBatch;
use App\Practice\DateRule;
use App\Questions\ExcelReader;
use App\Questions\ExcelTemplate;
use App\Questions\QuestionDraft;
use App\Questions\QuestionImporter;
use App\Questions\QuestionsInvalid;
use App\Questions\UnreadableFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportController extends Controller
{
    private const MAX_KILOBYTES = 50 * 1024;

    public function index(): Response
    {
        return Inertia::render('Admin/Import', [
            'logs' => ImportLog::latest('id')->limit(20)->get(['id', 'filename', 'row_count', 'status', 'message', 'created_at']),
            'batches' => QuestionSeedBatch::latest('id')->get(['name', 'question_count', 'ran_at']),
        ]);
    }

    public function template(ExcelTemplate $template): BinaryFileResponse
    {
        $file = tempnam(sys_get_temp_dir(), 'templat');
        $template->write($file);

        return response()->download($file, 'soal.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    public function upload(Request $request, ExcelReader $reader): RedirectResponse
    {
        $request->validate(['file' => 'required|file|max:'.self::MAX_KILOBYTES], [
            'file.required' => 'Pilih file dulu.', 'file.max' => 'File maksimal 50 MB.', 'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin terlalu besar.',
        ]);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'zip'], true)) {
            throw ValidationException::withMessages(['file' => 'Pakai file .xlsx atau .zip.']);
        }

        $log = ['user_id' => $request->user()->id, 'filename' => Str::limit($file->getClientOriginalName(), 200, '')];
        try {
            $rows = $reader->read($file->getRealPath(), $extension === 'zip');
        } catch (UnreadableFile $e) {
            ImportLog::create($log + ['status' => 'failed', 'message' => $e->getMessage()]);
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $path = $file->storeAs('imports', Str::uuid().'.'.$extension, 'local');
        $import = ImportLog::create($log + ['status' => 'preview', 'path' => $path, 'row_count' => count($rows)]);

        return redirect()->route('admin.import.show', $import);
    }

    public function show(Request $request, ImportLog $import, ExcelReader $reader, QuestionImporter $importer): Response
    {
        $drafts = $this->read($request, $import, $reader);
        $lines = array_keys($drafts);
        $errors = $importer->check(array_values($drafts));

        return Inertia::render('Admin/ImportPreview', [
            'import' => $import->only(['id', 'filename']),
            'rows' => array_map(fn ($draft, $i) => [
                'line' => $lines[$i], 'code' => $draft->code, 'topic' => $draft->topic, 'date' => $draft->date ?: DateRule::today(), 'body' => $draft->body,
                'images' => count($draft->images), 'errors' => array_values($errors[$i] ?? []),
            ], array_values($drafts), array_keys($lines)),
        ]);
    }

    public function save(Request $request, ImportLog $import, ExcelReader $reader, QuestionImporter $importer): RedirectResponse
    {
        $drafts = array_values($this->read($request, $import, $reader));
        $path = $import->path;

        try {
            $importer->save($drafts, alongside: function () use ($import, $drafts) {
                // Kunci baris ini, supaya dua klik tidak menyimpan dua kali.
                abort_unless(ImportLog::whereKey($import->id)->where('status', 'preview')->lockForUpdate()->exists(), 409);
                $import->update(['status' => 'saved', 'path' => null, 'row_count' => count($drafts)]);
            });
        } catch (QuestionsInvalid) {
            return back()->withErrors(['file' => 'Masih ada baris yang salah. Tidak ada soal yang disimpan.']);
        }
        Storage::disk('local')->delete($path);

        return redirect()->route('admin.questions.index')->with('notice', ['text' => count($drafts).' soal disimpan.']);
    }

    /** @return array<int, QuestionDraft> */
    private function read(Request $request, ImportLog $import, ExcelReader $reader): array
    {
        abort_unless($import->user_id === $request->user()->id && $import->status === 'preview' && $import->path, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($import->path), 404);

        return $reader->read($disk->path($import->path), str_ends_with($import->path, '.zip'));
    }
}
