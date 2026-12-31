<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\ActionLog;
use App\Models\AppSetting;
use App\Models\IdCardPrintReport;
use App\Models\IdCardTemplate;
use App\Models\User;
use App\Services\IdCardVariableService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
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

    public string $default_orientation = IdCardTemplate::DEFAULT_ORIENTATION;

    public float|string $default_width_mm = IdCardTemplate::DEFAULT_WIDTH_MM;

    public float|string $default_height_mm = IdCardTemplate::DEFAULT_HEIGHT_MM;

    public int|string $default_dpi = IdCardTemplate::DEFAULT_DPI;

    public float|string $default_bleed_mm = IdCardTemplate::DEFAULT_BLEED_MM;

    public int|string $default_jpg_quality = IdCardTemplate::DEFAULT_JPG_QUALITY;

    public string $default_tenure = IdCardPrintReport::DEFAULT_TENURE;

    /**
     * @var array<string, bool>
     */
    public array $allowed_vars = [];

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

        $defaults = IdCardTemplate::getPrintDefaults();
        $this->default_orientation = $defaults['orientation'];
        $this->default_width_mm = $defaults['width_mm'];
        $this->default_height_mm = $defaults['height_mm'];
        $this->default_dpi = $defaults['dpi'];
        $this->default_bleed_mm = $defaults['bleed_mm'];
        $this->default_jpg_quality = $defaults['jpg_quality'];
        $this->default_tenure = IdCardPrintReport::getDefaultTenure();

        $allowedSet = array_flip(IdCardVariableService::allowedKeys());
        $vars = [];
        foreach (array_keys(IdCardVariableService::definitions()) as $key) {
            $vars[$key] = isset($allowedSet[$key]);
        }
        $this->allowed_vars = $vars;
    }

    protected function isCurrentUserSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function form(Schema $schema): Schema
    {
        $canSave = $this->canShield('save');
        $isSuperAdmin = $this->isCurrentUserSuperAdmin();

        $components = [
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

            Section::make('Default Print Shop Card Settings')
                ->description('Default dimensions, print DPI, bleed margin, and JPEG export quality pre-filled when creating new ID Card Templates (default 55 × 85 mm portrait @ 300 DPI).')
                ->icon(Heroicon::OutlinedPrinter)
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                        ->schema([
                            Select::make('default_orientation')
                                ->label('Default Orientation')
                                ->options([
                                    'portrait' => 'Portrait (85 × 55 mm vertical)',
                                    'landscape' => 'Landscape (85 × 55 mm horizontal)',
                                ])
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                    $w = (float) ($get('default_width_mm') ?? 55);
                                    $h = (float) ($get('default_height_mm') ?? 85);
                                    if ($state === 'landscape' && $w < $h) {
                                        $set('default_width_mm', $h);
                                        $set('default_height_mm', $w);
                                    } elseif ($state === 'portrait' && $w > $h) {
                                        $set('default_width_mm', $h);
                                        $set('default_height_mm', $w);
                                    }
                                })
                                ->disabled(! $canSave),

                            TextInput::make('default_width_mm')
                                ->label('Default Width (mm)')
                                ->numeric()
                                ->step('0.5')
                                ->minValue(20)
                                ->maxValue(300)
                                ->suffix('mm')
                                ->required()
                                ->live(onBlur: true)
                                ->disabled(! $canSave),

                            TextInput::make('default_height_mm')
                                ->label('Default Height (mm)')
                                ->numeric()
                                ->step('0.5')
                                ->minValue(20)
                                ->maxValue(300)
                                ->suffix('mm')
                                ->required()
                                ->live(onBlur: true)
                                ->disabled(! $canSave),

                            Select::make('default_dpi')
                                ->label('Print Resolution (DPI)')
                                ->options([
                                    150 => '150 DPI (Draft / Screen)',
                                    300 => '300 DPI (Standard Print Shop)',
                                    600 => '600 DPI (High Detail Thermal / Offset)',
                                ])
                                ->required()
                                ->live()
                                ->disabled(! $canSave),

                            TextInput::make('default_bleed_mm')
                                ->label('Print Bleed Margin (mm)')
                                ->numeric()
                                ->step('0.5')
                                ->minValue(0)
                                ->maxValue(10)
                                ->suffix('mm')
                                ->helperText('Extra artwork area on each side for print-shop trimming (usually 0–3 mm).')
                                ->required()
                                ->live(onBlur: true)
                                ->disabled(! $canSave),

                            TextInput::make('default_jpg_quality')
                                ->label('JPEG Export Quality (%)')
                                ->numeric()
                                ->minValue(60)
                                ->maxValue(100)
                                ->suffix('%')
                                ->required()
                                ->disabled(! $canSave),

                            Select::make('default_tenure')
                                ->label('Default ID Card Tenure')
                                ->options(IdCardPrintReport::presetTenureOptions())
                                ->helperText(function (?string $state): string {
                                    $sampleExpiry = IdCardPrintReport::computeExpiryDate('2027-01-01', $state)?->format('d M Y') ?? '31 Dec 2027';

                                    return "Pre-selected validity duration (e.g. 01 Jan 2027 → {$sampleExpiry}).";
                                })
                                ->required()
                                ->live()
                                ->disabled(! $canSave),
                        ]),

                    TextEntry::make('default_pixel_preview')
                        ->label('Computed Canvas Resolution')
                        ->state(function (Get $get): string {
                            $wMm = max(20.0, (float) ($get('default_width_mm') ?? IdCardTemplate::DEFAULT_WIDTH_MM));
                            $hMm = max(20.0, (float) ($get('default_height_mm') ?? IdCardTemplate::DEFAULT_HEIGHT_MM));
                            $dpi = max(72, (int) ($get('default_dpi') ?? IdCardTemplate::DEFAULT_DPI));
                            $bleedMm = max(0.0, (float) ($get('default_bleed_mm') ?? 0));

                            $trimW = IdCardTemplate::mmToPx($wMm, $dpi);
                            $trimH = IdCardTemplate::mmToPx($hMm, $dpi);
                            $bleedPx = $bleedMm > 0 ? IdCardTemplate::mmToPx($bleedMm, $dpi) : 0;
                            $totalW = $trimW + ($bleedPx * 2);
                            $totalH = $trimH + ($bleedPx * 2);

                            return $bleedPx > 0
                                ? "{$trimW} × {$trimH} px trim • {$totalW} × {$totalH} px with {$bleedMm} mm bleed ({$dpi} DPI)"
                                : "{$trimW} × {$trimH} px ({$dpi} DPI, no bleed)";
                        })
                        ->badge()
                        ->color('success')
                        ->columnSpanFull(),
                ]),
        ];

        if ($isSuperAdmin) {
            $byCategory = collect(IdCardVariableService::definitions())->groupBy('category');
            $categoryFieldsets = [];

            foreach ($byCategory as $category => $defs) {
                $toggles = [];
                foreach ($defs as $def) {
                    $toggles[] = Toggle::make('allowed_vars.'.$def['key'])
                        ->label($def['label'])
                        ->helperText($def['description'])
                        ->inline(false);
                }

                $categoryFieldsets[] = Fieldset::make((string) $category)
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->schema($toggles),
                    ])
                    ->columnSpanFull();
            }

            $components[] = Section::make('Allowed ID Card Template Variables (Super Admin Only)')
                ->description('Control which employee database fields and card elements can be added to ID card templates or exposed during card generation. Unchecked fields are hidden in the designer and stripped from export payloads.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->schema($categoryFieldsets);
        }

        return $schema->components($components);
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
            'default_orientation' => ['required', 'in:portrait,landscape'],
            'default_width_mm' => ['required', 'numeric', 'min:20', 'max:300'],
            'default_height_mm' => ['required', 'numeric', 'min:20', 'max:300'],
            'default_dpi' => ['required', 'integer', 'min:72', 'max:1200'],
            'default_bleed_mm' => ['required', 'numeric', 'min:0', 'max:10'],
            'default_jpg_quality' => ['required', 'integer', 'min:60', 'max:100'],
            'default_tenure' => ['required', 'in:'.implode(',', array_keys(IdCardPrintReport::tenureMonthsMap()))],
        ]);

        $normalizedPath = IdCardPrintReport::normalizeImagePath($this->image_path);
        $normalizedExt = IdCardPrintReport::normalizeImageExtension($this->image_extension);

        $this->image_path = $normalizedPath;
        $this->image_extension = $normalizedExt;

        AppSetting::set(IdCardPrintReport::SETTING_IMAGE_PATH, $normalizedPath);
        AppSetting::set(IdCardPrintReport::SETTING_IMAGE_EXTENSION, $normalizedExt);

        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_ORIENTATION, $this->default_orientation);
        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_WIDTH_MM, number_format((float) $this->default_width_mm, 2, '.', ''));
        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_HEIGHT_MM, number_format((float) $this->default_height_mm, 2, '.', ''));
        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_DPI, (string) ((int) $this->default_dpi));
        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_BLEED_MM, number_format((float) $this->default_bleed_mm, 2, '.', ''));
        AppSetting::set(IdCardTemplate::SETTING_DEFAULT_JPG_QUALITY, (string) ((int) $this->default_jpg_quality));
        AppSetting::set(IdCardPrintReport::SETTING_DEFAULT_TENURE, $this->default_tenure);

        if ($this->isCurrentUserSuperAdmin()) {
            $enabledKeys = [];
            foreach ($this->allowed_vars as $key => $enabled) {
                if ((bool) $enabled) {
                    $enabledKeys[] = (string) $key;
                }
            }
            IdCardVariableService::setAllowedKeys($enabledKeys);
        }

        Notification::make()
            ->title('ID Card Print Settings Saved')
            ->body("CSV preview: {$normalizedPath}cwd001{$normalizedExt}")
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
                IdCardTemplate::SETTING_DEFAULT_ORIENTATION,
                IdCardTemplate::SETTING_DEFAULT_WIDTH_MM,
                IdCardTemplate::SETTING_DEFAULT_HEIGHT_MM,
                IdCardTemplate::SETTING_DEFAULT_DPI,
                IdCardTemplate::SETTING_DEFAULT_BLEED_MM,
                IdCardTemplate::SETTING_DEFAULT_JPG_QUALITY,
                IdCardPrintReport::SETTING_DEFAULT_TENURE,
                IdCardVariableService::SETTING_ALLOWED_VARIABLES,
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
            IdCardTemplate::SETTING_DEFAULT_ORIENTATION => 'Default Orientation',
            IdCardTemplate::SETTING_DEFAULT_WIDTH_MM => 'Default Card Width (mm)',
            IdCardTemplate::SETTING_DEFAULT_HEIGHT_MM => 'Default Card Height (mm)',
            IdCardTemplate::SETTING_DEFAULT_DPI => 'Default Print DPI',
            IdCardTemplate::SETTING_DEFAULT_BLEED_MM => 'Default Print Bleed (mm)',
            IdCardTemplate::SETTING_DEFAULT_JPG_QUALITY => 'Default JPG Quality (%)',
            IdCardPrintReport::SETTING_DEFAULT_TENURE => 'Default ID Card Tenure',
            IdCardVariableService::SETTING_ALLOWED_VARIABLES => 'Allowed Template Variables',
            default => $key,
        };
    }
}
