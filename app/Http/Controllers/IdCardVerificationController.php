<?php

namespace App\Http\Controllers;

use App\Services\IdCardVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class IdCardVerificationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $verdict = app(IdCardVerificationService::class)->resolveVerdict(
            rawInput: $token,
            scanMethod: 'public_qr',
            includeInternalDetails: false,
        );

        return response()
            ->view('id-cards.verify-result', [
                'verdict' => $verdict,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
