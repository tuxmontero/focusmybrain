<?php

namespace App\Models;

use Database\Factories\DashboardLayoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['orientation', 'layout'])]
class DashboardLayout extends Model
{
    /** @use HasFactory<DashboardLayoutFactory> */
    use HasFactory;

    public const LANDSCAPE = 'landscape';

    public const PORTRAIT = 'portrait';

    public const ORIENTATIONS = [self::LANDSCAPE, self::PORTRAIT];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layout' => 'array',
        ];
    }
}
