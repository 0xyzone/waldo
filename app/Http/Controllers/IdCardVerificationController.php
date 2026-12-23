<?php

namespace App\Http\Controllers;

use App\Filament\Pages\VerifyIdCard;
use App\Services\IdCardVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class IdCardVerificationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        abort_unless(VerifyIdCard::canAccess(), 403, 'You do not have permission to verify employee ID cards.');

        $verdict = app(IdCardVerificationService::class)->verifyAndLog(
            rawInput: $token,
            scanMethod: 'qr_link',
            request: $request,
        );

        return response()->view('id-cards.verify-result', [
            'verdict' => $verdict,
            'scannerUrl' => VerifyIdCard::getUrl(),
        ]);
    }
}
