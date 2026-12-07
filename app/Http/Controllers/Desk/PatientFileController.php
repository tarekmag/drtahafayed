<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientFile;
use App\Support\Authorization\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientFileController extends Controller
{
    public function __invoke(Request $request, Patient $patient, PatientFile $file): StreamedResponse
    {
        abort_unless($request->user()?->can(Permissions::PatientFilesManage), 403);
        abort_unless($file->patient_id === $patient->id, 404);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        $mime = in_array($file->mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)
            ? $file->mime
            : 'application/octet-stream';

        return Storage::disk('local')->response(
            $file->path,
            $file->original_name,
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            $mime === 'application/octet-stream' ? 'attachment' : 'inline',
        );
    }
}
