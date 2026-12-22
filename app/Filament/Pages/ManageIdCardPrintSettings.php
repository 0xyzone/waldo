<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\ActionLog;
use App\Models\AppSetting;
use App\Models\IdCardPrintReport;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ManageIdCardPrintSettings extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Cog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'IT';

    protected static ?string $navigationLabel = 'ID Card Print Settings';

    protected static ?string $title = 'ID Card Print Settings';

    protected static ?string $slug = 'id-card-print-settings';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.manage-id-card-print-settings';

    public string $image_path = '';

    public string $image_extension = '';

    /**
     * @return array<string, string>
     */
    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View ID Card Print Settings',
            'save' => 'Manage ID Card Print Settings',
        ];
    }

    public function mount(): void
    {
        $this->image_path = IdCardPrintReport::getConfiguredImagePath();
        $this->image_extension = IdCardPrintReport::getConfiguredImageExtension();
    }

    public function form(Schema $schema): Schema
    {
        $canSave = $this->canShield('save');

        return $schema
            ->components([
                Section::make('ID Card Photo Path Configuration')
                    ->description('Configure the local folder path and image extension used to construct the "img" column when downloading ID Card Print CSV files (Path + lowercase employee code + Extension).')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('image_path')
                                    ->label('Photo Folder Path')
                                    ->placeholder(IdCardPrintReport::DEFAULT_IMAGE_PATH)
                                    ->helperText('Example: Z:\\New ID Card\\Photos\\circle\\ — trailing separator is added automatically if omitted.')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->disabled(! $canSave),

                                TextInput::make('image_extension')
                                    ->label('Image File Extension')
                                    ->placeholder(IdCardPrintReport::DEFAULT_IMAGE_EXTENSION)
                                    ->helperText('Example: .png, .jpg, .jpeg, .webp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->disabled(! $canSave),
                            ]),

                        TextEntry::make('image_path_preview')
                            ->label('CSV Image Column Preview (Sample: cwd001)')
                            ->state(fn (Get $get): string => IdCardPrintReport::buildImagePathForEmployeeCode(
                                'cwd001',
                                (string) ($get('image_path') ?? ''),
                                (string) ($get('image_extension') ?? ''),
                            ))
                            ->fontFamily('mono')
                            ->badge()
                            ->color('info')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        if (! $this->canShield('save')) {
            Notification::make()
                ->title('Permission Denied')
                ->body('You do not have permission to update ID Card Print settings.')
                ->danger()
                ->send();

            return;
        }

        $this->validate([
            'image_path' => ['required', 'string', 'max:500'],
            'image_extension' => ['required', 'string', 'max:20'],
        ]);

        $normalizedPath = IdCardPrintReport::normalizeImagePath($this->image_path);
        $normalizedExt = IdCardPrintReport::normalizeImageExtension($this->image_extension);

        $this->image_path = $normalizedPath;
        $this->image_extension = $normalizedExt;

        AppSetting::set(IdCardPrintReport::SETTING_IMAGE_PATH, $normalizedPath);
        AppSetting::set(IdCardPrintReport::SETTING_IMAGE_EXTENSION, $normalizedExt);

        Notification::make()
            ->title('ID Card Print Settings Saved')
            ->body("Preview: {$normalizedPath}cwd001{$normalizedExt}")
            ->success()
            ->send();
    }

    /**
     * Fetch chronological Action Log entries for ID Card Print settings.
     *
     * @return Collection<int, ActionLog>
     */
    public function getActionLogsProperty(): Collection
    {
        return ActionLog::query()
            ->where('actionable_type', AppSetting::class)
            ->whereIn('actionable_id', [
                IdCardPrintReport::SETTING_IMAGE_PATH,
                IdCardPrintReport::SETTING_IMAGE_EXTENSION,
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    public function getSettingLabel(string $key): string
    {
        return match ($key) {
            IdCardPrintReport::SETTING_IMAGE_PATH => 'Photo Folder Path',
            IdCardPrintReport::SETTING_IMAGE_EXTENSION => 'Image File Extension',
            default => $key,
        };
    }
}
