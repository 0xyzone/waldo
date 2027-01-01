<?php

namespace Tests\Unit;

use App\Models\EmployeeIdVerification;
use App\Services\IdCardVerificationService;
use PHPUnit\Framework\TestCase;

class IdCardVerificationTokenAndSnapshotTest extends TestCase
{
    public function test_extract_token_handles_full_verify_urls_and_raw_tokens(): void
    {
        $service = new IdCardVerificationService;

        $this->assertSame(
            'abc123def456ghij',
            $service->extractToken('https://waldo.suminshrestha.com.np/verify/abc123def456ghij')
        );

        $this->assertSame(
            'abc123def456ghij',
            $service->extractToken('https://waldo.suminshrestha.com.np/verify/abc123def456ghij?source=cam#top')
        );

        $this->assertSame(
            'CWD001',
            $service->extractToken('  CWD001  ')
        );
    }

    public function test_snapshot_photo_url_returns_null_when_no_snapshot_photo_exists(): void
    {
        $verification = new EmployeeIdVerification([
            'employee_code' => 'CWD001',
            'verify_token' => 'tok_12345678',
            'card_snapshot' => ['employee_name' => 'Prabal Pradhan'],
        ]);

        $this->assertNull($verification->snapshotPhotoUrl());

        $emptyVerification = new EmployeeIdVerification([
            'employee_code' => 'CWD002',
            'verify_token' => 'tok_87654321',
        ]);

        $this->assertNull($emptyVerification->snapshotPhotoUrl());
    }
}
