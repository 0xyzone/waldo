<?php

namespace Tests\Unit;

use App\Livewire\IdCardRequestQuickGenerator;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class DatePickerFocusAndModalScrollTest extends TestCase
{
    public function test_date_picker_views_preserve_trigger_focus_and_suppress_mouse_focus_theft(): void
    {
        $views = [
            dirname(__DIR__, 2).'/resources/views/filament/forms/components/clean-date-picker.blade.php',
            dirname(__DIR__, 2).'/resources/views/components/ad-date-picker.blade.php',
        ];

        foreach ($views as $viewPath) {
            $content = file_get_contents($viewPath);
            $this->assertIsString($content);
            $this->assertStringContainsString("if (!\$event.target.closest('input, textarea, select')) \$event.preventDefault()", $content);
            $this->assertStringContainsString('x-on:mousedown.prevent.stop', $content);
            $this->assertStringContainsString('this.$refs.trigger.focus({ preventScroll: true })', $content);
            $this->assertStringContainsString('closePanel(true)', $content);
        }
    }

    public function test_modal_scroll_lock_guard_strips_x_cloak_and_restores_scroll_across_morph(): void
    {
        $guardPath = dirname(__DIR__, 2).'/resources/views/filament/modal-scroll-lock-guard.blade.php';
        $content = file_get_contents($guardPath);
        $this->assertIsString($content);
        $this->assertStringContainsString('stripCloakFromOpenModals', $content);
        $this->assertStringContainsString("toEl.removeAttribute('x-cloak')", $content);
        $this->assertStringContainsString('captureScrollSnapshots', $content);
        $this->assertStringContainsString('restoreScrollSnapshots', $content);
        $this->assertStringContainsString("window.scrollTo({ left: winX, top: winY, behavior: 'instant' })", $content);
    }

    public function test_quick_generator_payload_does_not_reset_selected_dates_and_preserves_scroll_container_key(): void
    {
        $method = new ReflectionMethod(IdCardRequestQuickGenerator::class, 'getQuickPayloadProperty');
        $lines = file($method->getFileName());
        $body = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

        $this->assertStringNotContainsString('$this->tenure =', $body);
        $this->assertStringNotContainsString('$this->issuedDate =', $body);
        $this->assertStringNotContainsString('$this->expiryDate =', $body);

        $viewContent = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/id-card-request-quick-generator.blade.php');
        $this->assertIsString($viewContent);
        $this->assertStringContainsString('wire:key="quick-generator-left-scroll-{{ $record->id }}"', $viewContent);
        $this->assertStringNotContainsString('<script', $viewContent);
        $this->assertStringContainsString('initialPayload: @js($payload)', $viewContent);
    }
}
