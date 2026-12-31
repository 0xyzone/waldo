<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;

class CustomFont extends Model
{
    use HasActionLogs;

    protected $fillable = [
        'family_name',
        'file_name',
        'original_name',
        'style',
        'weight',
    ];
}
