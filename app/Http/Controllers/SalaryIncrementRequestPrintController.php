<?php

namespace App\Http\Controllers;

use App\Models\SalaryIncrementRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SalaryIncrementRequestPrintController extends Controller
{
    /**
     * Print blank salary increment recommendation form (A4).
     */
    public function printBlank(Request $request): Response
    {
        $user = Auth::user();
        abort_unless($user instanceof User && Gate::forUser($user)->allows('viewAny', SalaryIncrementRequest::class), 403);

        $sheets = max(1, min(20, (int) $request->query('sheets', 1)));

        return response()->view('salary-increment-requests.print-form', [
            'isRecord' => false,
            'record' => null,
            'sheets' => $sheets,
        ]);
    }

    /**
     * Print salary increment recommendation form for a specific record (A4).
     */
    public function printRecord(Request $request, SalaryIncrementRequest $record): Response
    {
        $user = Auth::user();
        abort_unless($user instanceof User && Gate::forUser($user)->allows('view', $record), 403);

        $record->loadMissing([
            'employee',
            'hod',
            'department',
            'currentDesignation',
            'proposedDesignation',
            'hrAcknowledgedBy',
            'financeAcknowledgedBy',
        ]);

        return response()->view('salary-increment-requests.print-form', [
            'isRecord' => true,
            'record' => $record,
            'sheets' => 1,
        ]);
    }
}
