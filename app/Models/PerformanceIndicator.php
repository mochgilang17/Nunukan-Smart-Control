<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceIndicator extends Model
{
    use HasFactory;

    public const CODE_TARGET = 'target';

    public const CODE_TIME = 'time';

    public const CODE_QUALITY = 'quality';

    public const CODE_REPORTING = 'reporting';

    protected $fillable = [
        'code',
        'name',
        'description',
        'weight',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function weightPercent(): float
    {
        return round($this->weight * 100, 2);
    }
}
