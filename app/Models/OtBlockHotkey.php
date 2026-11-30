<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class OtBlockHotkey extends Model
{
    protected $fillable = [
        'user_id',
        'ot_block_id',
        'hotkey',
    ];

    public const RESERVED_UNMODIFIED_KEYS = [
        '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.',
        'enter', 'tab', 'backspace', 'delete', 'escape', 'space',
        'arrowup', 'arrowdown', 'arrowleft', 'arrowright',
        'home', 'end', 'pageup', 'pagedown', 'capslock', 'numlock',
        'f5', 'f12',
    ];

    public const RESERVED_COMBOS = [
        'ctrl+c', 'ctrl+v', 'ctrl+x', 'ctrl+a', 'ctrl+z',
        'ctrl+r', 'ctrl+w', 'ctrl+t', 'ctrl+k', 'ctrl+f',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(OtBlock::class, 'ot_block_id');
    }

    /**
     * Get map of [ot_block_id => hotkey] for a user.
     *
     * @return Collection<int, string>
     */
    public static function forUser(int $userId): Collection
    {
        return static::where('user_id', $userId)->pluck('hotkey', 'ot_block_id');
    }

    /**
     * Normalize and validate a recorded hotkey string.
     *
     * @return array{ok: bool, hotkey: ?string, error: ?string}
     */
    public static function normalizeAndValidate(?string $raw): array
    {
        $trimmed = strtolower(trim((string) $raw));
        if ($trimmed === '') {
            return ['ok' => true, 'hotkey' => null, 'error' => null];
        }

        $parts = array_values(array_filter(array_map('trim', explode('+', $trimmed))));
        if (empty($parts)) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'Invalid key combination.'];
        }

        $key = array_pop($parts);
        $allowedMods = ['ctrl', 'alt', 'shift', 'meta'];
        $mods = [];
        foreach ($allowedMods as $mod) {
            if (in_array($mod, $parts, true)) {
                $mods[] = $mod;
            }
        }

        if (in_array($key, $allowedMods, true)) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'Modifier key alone cannot be a hotkey.'];
        }

        $hasPrimaryMod = in_array('ctrl', $mods, true) || in_array('alt', $mods, true) || in_array('meta', $mods, true);

        if (! $hasPrimaryMod && in_array($key, self::RESERVED_UNMODIFIED_KEYS, true)) {
            return [
                'ok' => false,
                'hotkey' => null,
                'error' => 'Digits (0-9), period (.), Space, and navigation keys cannot be used without Ctrl/Alt/Meta.',
            ];
        }

        $normalized = empty($mods) ? $key : implode('+', $mods).'+'.$key;

        if (in_array($normalized, self::RESERVED_COMBOS, true)) {
            return [
                'ok' => false,
                'hotkey' => null,
                'error' => 'That browser/system shortcut is reserved.',
            ];
        }

        if (strlen($normalized) > 32) {
            return ['ok' => false, 'hotkey' => null, 'error' => 'Hotkey string is too long.'];
        }

        return ['ok' => true, 'hotkey' => $normalized, 'error' => null];
    }

    /**
     * Save or clear a user's hotkey for a block, checking uniqueness.
     *
     * @return array{ok: bool, hotkey: ?string, error: ?string}
     */
    public static function setForUser(int $userId, int $otBlockId, ?string $raw): array
    {
        $parsed = static::normalizeAndValidate($raw);
        if (! $parsed['ok']) {
            return $parsed;
        }

        $hotkey = $parsed['hotkey'];

        if ($hotkey === null) {
            static::where('user_id', $userId)
                ->where('ot_block_id', $otBlockId)
                ->delete();

            return ['ok' => true, 'hotkey' => null, 'error' => null];
        }

        $conflict = static::with('block:id,name')
            ->where('user_id', $userId)
            ->where('hotkey', $hotkey)
            ->where('ot_block_id', '!=', $otBlockId)
            ->first();

        if ($conflict) {
            $blockName = $conflict->block?->name ?? 'another block';

            return [
                'ok' => false,
                'hotkey' => null,
                'error' => 'Hotkey ['.static::formatLabel($hotkey)."] is already assigned to Block {$blockName}.",
            ];
        }

        static::updateOrCreate(
            ['user_id' => $userId, 'ot_block_id' => $otBlockId],
            ['hotkey' => $hotkey]
        );

        return ['ok' => true, 'hotkey' => $hotkey, 'error' => null];
    }

    public static function formatLabel(?string $hotkey): string
    {
        if (! $hotkey) {
            return '';
        }

        return collect(explode('+', $hotkey))
            ->map(fn (string $part): string => match (strtolower($part)) {
                'ctrl' => 'Ctrl',
                'alt' => 'Alt',
                'shift' => 'Shift',
                'meta' => 'Cmd',
                'space' => 'Space',
                default => strlen($part) === 1 ? strtoupper($part) : ucfirst($part),
            })
            ->implode(' + ');
    }
}
