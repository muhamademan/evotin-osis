<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CandidateController extends Controller
{
    public function index()
    {
        return view('admin.candidates.index', ['candidates' => Candidate::withCount('votes')->orderBy('number')->get()]);
    }

    public function create()
    {
        $next = (int) Candidate::max('number') + 1;

        return view('admin.candidates.form', ['candidate' => new Candidate(['number' => $next, 'color' => Candidate::COLORS[($next - 1) % 8], 'missions' => []])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['photo_path'] = $request->hasFile('photo') ? $this->storePhoto($request->file('photo')) : null;
        $c = Candidate::create($data);
        AuditLog::record('candidate_create', "Tambah paslon No. {$c->number}: {$c->chair_name} & {$c->vice_name}");

        return redirect()->route('admin.candidates.index')->with('success', 'Kandidat berhasil ditambahkan.');
    }

    public function edit(Candidate $candidate)
    {
        return view('admin.candidates.form', compact('candidate'));
    }

    public function update(Request $request, Candidate $candidate)
    {
        $data = $this->validated($request, $candidate);

        if ($request->hasFile('photo')) {
            $this->deletePhoto($candidate);
            $data['photo_path'] = $this->storePhoto($request->file('photo'));
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($candidate);
            $data['photo_path'] = null;
        }

        $candidate->update($data);
        AuditLog::record('candidate_update', "Ubah paslon No. {$candidate->number}");

        return redirect()->route('admin.candidates.index')->with('success', 'Kandidat berhasil diperbarui.');
    }

    public function destroy(Candidate $candidate)
    {
        if ($candidate->votes()->exists()) {
            return back()->with('error', 'Kandidat yang sudah memiliki suara tidak dapat dihapus. Reset suara terlebih dahulu.');
        }
        $this->deletePhoto($candidate);
        AuditLog::record('candidate_delete', "Hapus paslon No. {$candidate->number}: {$candidate->chair_name}");
        $candidate->delete();

        return back()->with('success', 'Kandidat dihapus.');
    }

    private function validated(Request $request, ?Candidate $candidate = null): array
    {
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:99', Rule::unique('candidates', 'number')->ignore($candidate)],
            'chair_name' => ['required', 'string', 'max:100'],
            'vice_name' => ['required', 'string', 'max:100'],
            'classes' => ['nullable', 'string', 'max:150'],
            'vision' => ['required', 'string', 'max:1000'],
            'missions' => ['required', 'string', 'max:3000'],
            'color' => ['required', Rule::in(Candidate::COLORS)],
            // Hanya gambar asli; ukuran & dimensi dibatasi.
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=100,min_height=100,max_width=6000,max_height=6000'],
        ], [], [
            'number' => 'nomor urut', 'chair_name' => 'nama calon ketua', 'vice_name' => 'nama calon wakil',
            'vision' => 'visi', 'missions' => 'misi', 'photo' => 'foto',
        ]);

        $data['missions'] = collect(preg_split('/\r\n|\r|\n/', $data['missions']))
            ->map(fn ($m) => Str::limit(trim($m), 300, ''))->filter()->take(15)->values()->all();
        unset($data['photo']);

        return $data;
    }

    /**
     * Foto dibuat ulang (re-encode) dengan GD → membuang metadata EXIF dan
     * kode berbahaya yang mungkin disisipkan di file gambar (polyglot).
     * Nama file acak, ekstensi selalu .webp.
     */
    private function storePhoto(UploadedFile $file): string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            throw ValidationException::withMessages(['photo' => 'File gambar rusak atau tidak didukung.']);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, 800 / max($w, $h));
        $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);

        ob_start();
        imagewebp($dst, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        $path = 'candidates/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    private function deletePhoto(Candidate $candidate): void
    {
        if ($candidate->photo_path && str_starts_with($candidate->photo_path, 'candidates/')) {
            Storage::disk('public')->delete($candidate->photo_path);
        }
    }
}
