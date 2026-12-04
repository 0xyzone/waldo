<?php

namespace App\Filament\Actions;

use App\Models\AppSetting;
use App\Models\EmployeeContract;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

class CreateRecordLetterAction
{
    /**
     * Resolve the linked LetterTemplate ID for a given source type and optional record.
     */
    public static function resolveTemplateId(string $sourceType, ?Model $record = null): ?string
    {
        if ($sourceType === 'contract') {
            return EmployeeContract::resolveLetterTemplateId($record instanceof EmployeeContract ? $record : null);
        }

        $settingKey = match ($sourceType) {
            'promotion' => 'letter_template_promotion_id',
            'transfer' => 'letter_template_transfer_id',
            'leaver' => 'letter_template_leaver_id',
            'terminated' => 'letter_template_terminated_id',
            default => throw new \InvalidArgumentException("Unsupported letter source type: {$sourceType}"),
        };

        $templateId = AppSetting::get($settingKey);

        return filled($templateId) ? (string) $templateId : null;
    }

    /**
     * Build a reusable "Create Letter" table row action for a given resource type.
     */
    public static function make(string $sourceType): Action
    {
        // Validate supported source types up front at action registration time.
        if ($sourceType !== 'contract') {
            self::resolveTemplateId($sourceType);
        }

        return Action::make('createLetter')
            ->label('Create Letter')
            ->icon('heroicon-o-document-text')
            ->color('primary')
            ->button()
            ->action(function (Model $record, $livewire) use ($sourceType): void {
                $templateId = self::resolveTemplateId($sourceType, $record);

                if (empty($templateId)) {
                    Notification::make()
                        ->title('No Letter Template Linked')
                        ->body('Please link a letter template for this resource under System Settings → Letter Template Linking first.')
                        ->warning()
                        ->send();

                    return;
                }

                $url = route('letters.generate', [
                    'template_id' => $templateId,
                    'employee_code' => $record->employee_id,
                    'source_type' => $sourceType,
                    'source_id' => $record->getKey(),
                ]);

                $livewire->js('window.open('.json_encode($url).', "_blank")');
            });
    }
}
