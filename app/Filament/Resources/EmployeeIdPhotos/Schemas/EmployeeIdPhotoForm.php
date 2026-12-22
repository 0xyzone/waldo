<?php

namespace App\Filament\Resources\EmployeeIdPhotos\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Models\EmployeeIdPhoto;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class EmployeeIdPhotoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Employee Directory Details')
                    ->description('Synced live from the Employee Directory.')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                Placeholder::make('dir_employee_code')
                                    ->label('Employee Code')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto ? ($record->employee_code ?: '—') : '—'),
                                Placeholder::make('dir_employee_name')
                                    ->label('Full Name')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto ? ($record->employee?->name ?? '—') : '—'),
                                Placeholder::make('dir_employee_status')
                                    ->label('Status')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto ? ($record->employee?->employee_status ?? '—') : '—'),
                            ]),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Placeholder::make('dir_department')
                                    ->label('Department')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto ? ($record->employee?->department?->name ?? 'Unassigned') : '—'),
                                Placeholder::make('dir_designation')
                                    ->label('Designation')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto ? ($record->employee?->designation?->name ?? 'Unassigned') : '—'),
                            ]),
                    ])
                    ->columnSpanFull(),
                Section::make('Circle ID Card Photo (PNG)')
                    ->description('Upload and circle-crop the portrait photo. Automatically normalized and saved as a transparent circular PNG named after the employee code.')
                    ->schema([
                        self::makePhotoUploadField(required: true)
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Placeholder::make('stored_filename')
                                    ->label('Output File')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto && $record->hasPhoto()
                                        ? $record->download_filename
                                        : 'Will be saved as '.($record instanceof EmployeeIdPhoto ? $record->download_filename : 'employee.png')),
                                Placeholder::make('last_uploaded_info')
                                    ->label('Last Uploaded')
                                    ->content(fn (?Model $record): string => $record instanceof EmployeeIdPhoto && $record->photo_uploaded_at
                                        ? $record->photo_uploaded_at->format('d M Y, H:i').($record->uploader?->name ? ' by '.$record->uploader->name : '')
                                        : 'Not uploaded yet'),
                            ]),
                    ])
                    ->columnSpanFull(),
                ActionLogSection::make(),
            ]);
    }

    public static function makePhotoUploadField(bool $required = false): FileUpload
    {
        return FileUpload::make('photo_path')
            ->label('Circular ID Photo (PNG)')
            ->helperText('Upload a PNG, JPG, JPEG, or WebP photo. Use the built-in circle cropper to center the portrait — it is stored as a circular transparent PNG.')
            ->disk(EmployeeIdPhoto::PHOTO_DISK)
            ->directory(EmployeeIdPhoto::PHOTO_DIRECTORY)
            ->visibility('public')
            ->image()
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
            ->maxSize(8192)
            ->imageEditor()
            ->circleCropper()
            ->imageAspectRatio('1:1')
            ->automaticallyOpenImageEditorForAspectRatio()
            ->imageEditorAspectRatioOptions(['1:1'])
            ->imagePreviewHeight('220')
            ->required($required)
            ->validationMessages([
                'required' => 'Please upload a portrait photo and wait for the upload to complete before saving.',
            ])
            ->extraAttributes([
                'data-id-photo-upload' => 'true',
                'data-id-photo-required' => $required ? 'true' : 'false',
            ])
            ->openable()
            ->downloadable()
            ->deletable();
    }
}
