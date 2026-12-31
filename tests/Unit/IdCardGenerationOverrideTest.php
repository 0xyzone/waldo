<?php

namespace Tests\Unit;

use App\Services\IdCardGenerationService;
use PHPUnit\Framework\TestCase;

class IdCardGenerationOverrideTest extends TestCase
{
    public function test_build_filename_base_handles_existing_and_custom_entries(): void
    {
        $this->assertSame(
            'CWD001 - Prabal Pradhan',
            IdCardGenerationService::buildFilenameBase('cwd001', '  Prabal   Pradhan ')
        );

        $this->assertSame(
            'Jasmine Tuladhar',
            IdCardGenerationService::buildFilenameBase('', 'Jasmine Tuladhar')
        );

        $this->assertSame(
            'CWD099',
            IdCardGenerationService::buildFilenameBase('CWD099', '')
        );
    }
}
