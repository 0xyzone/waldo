<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EmployeeIdVerification extends Model
{
    use HasActionLogs;

    protected $fillable = [
        'employee_code',
        'verify_token',
        'token_version',
        'is_revoked',
        'generated_by',
        'last_rotated_by',
        'last_rotated_at',
        'card_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token_version' => 'integer',
            'is_revoked' => 'boolean',
            'last_rotated_at' => 'datetime',
            'card_snapshot' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_code', 'employee_code');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function lastRotatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_rotated_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(IdCardVerificationLog::class, 'employee_id_verification_id');
    }

    public function verificationUrl(): string
    {
        return route('id-card.verify', ['token' => $this->verify_token]);
    }

    public function snapshotPhotoUrl(): ?string
    {
        $path = ltrim(trim((string) ($this->card_snapshot['temp_photo_path'] ?? '')), '/');
        if ($path === '' || ! Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists($path)) {
            return null;
        }

        return Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->url($path).'?v='.(string) ($this->updated_at?->timestamp ?? time());
    }

    public static function generateUniqueToken(): string
    {
        do {
            $token = bin2hex(random_bytes(20));
        } while (static::query()->where('verify_token', $token)->exists());

        return $token;
    }

    public static function ensureForEmployeeCode(string $employeeCode): self
    {
        $existing = static::query()->where('employee_code', $employeeCode)->first();
        if ($existing instanceof self) {
            return $existing;
        }

        return static::query()->create([
            'employee_code' => $employeeCode,
            'verify_token' => self::generateUniqueToken(),
            'token_version' => 1,
            'is_revoked' => false,
            'generated_by' => Auth::id(),
        ]);
    }

    public function rotateToken(): self
    {
        $this->update([
            'verify_token' => self::generateUniqueToken(),
            'token_version' => ((int) $this->token_version) + 1,
            'is_revoked' => false,
            'last_rotated_by' => Auth::id(),
            'last_rotated_at' => now(),
        ]);

        return $this->fresh() ?? $this;
    }
}
