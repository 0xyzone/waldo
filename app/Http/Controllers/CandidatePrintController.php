<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CandidatePrintController extends Controller
{
    /**
     * Display a printable view of candidate CV images.
     */
    public function print(Candidate $candidate, Request $request): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User && Gate::forUser($user)->allows('view', $candidate), 403);

        $candidate->loadMissing('department');
        $images = $candidate->getCvImageUrls();
        $includeHeader = $request->boolean('header', true);

        return view('candidates.print', [
            'candidate' => $candidate,
            'images' => $images,
            'includeHeader' => $includeHeader,
        ]);
    }
}
