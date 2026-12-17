<?php

namespace App\Http\Controllers\Desk;

use App\Exports\Desk\BookingsExport;
use App\Http\Controllers\Controller;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->can(Permissions::ReportsExport), 403);

        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $clinicId = CurrentClinic::id();

        return Excel::download(
            new BookingsExport($from !== '' ? $from : null, $to !== '' ? $to : null, $clinicId),
            'bookings.xlsx',
        );
    }
}
