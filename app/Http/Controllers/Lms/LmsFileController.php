<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\LmsAssignment;
use App\Models\LmsMaterial;
use App\Models\LmsSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsFileController extends Controller
{
    public function downloadMaterial(Request $request, LmsMaterial $material): StreamedResponse
    {
        $user = $request->user();
        if (! $user || ! $material->course->isAccessibleBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke materi ini.');
        }

        if (! $material->is_published && ! $user->hasPermission('courses.manage') && ! $user->isSuperAdmin()) {
            abort(403, 'Materi belum dipublikasikan.');
        }

        if (! $material->file_path || ! Storage::disk('local')->exists($material->file_path)) {
            abort(404, 'Berkas materi tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $material->file_path,
            $material->file_name ?: basename($material->file_path)
        );
    }

    public function previewMaterial(Request $request, LmsMaterial $material): StreamedResponse
    {
        $user = $request->user();
        if (! $user || ! $material->course->isAccessibleBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke materi ini.');
        }

        if (! $material->file_path || ! Storage::disk('local')->exists($material->file_path)) {
            abort(404, 'Berkas materi tidak ditemukan.');
        }

        return Storage::disk('local')->response(
            $material->file_path,
            $material->file_name ?: basename($material->file_path),
            ['Content-Type' => $material->file_mime ?: 'application/octet-stream']
        );
    }

    public function downloadAssignment(Request $request, LmsAssignment $assignment): StreamedResponse
    {
        $user = $request->user();
        if (! $user || ! $assignment->course->isAccessibleBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke lampiran tugas ini.');
        }

        if (! $assignment->attachment_path || ! Storage::disk('local')->exists($assignment->attachment_path)) {
            abort(404, 'Lampiran tugas tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $assignment->attachment_path,
            $assignment->attachment_name ?: basename($assignment->attachment_path)
        );
    }

    public function downloadSubmission(Request $request, LmsSubmission $submission): StreamedResponse
    {
        $user = $request->user();
        $course = $submission->assignment->course;

        if (! $user || ! $course->isAccessibleBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke berkas pengumpulan ini.');
        }

        // Jika siswa, hanya boleh mengunduh miliknya sendiri
        if (! $user->hasPermission('assignments.grade') && ! $user->isSuperAdmin()) {
            $studentId = $user->studentProfile?->id;
            if (! $studentId || $submission->student_id !== $studentId) {
                abort(403, 'Anda hanya dapat mengunduh berkas pengumpulan milik Anda sendiri.');
            }
        }

        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'Berkas pengumpulan tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $submission->file_path,
            $submission->file_name ?: basename($submission->file_path)
        );
    }
}
