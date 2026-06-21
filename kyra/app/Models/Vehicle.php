<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'name',
        'category',
        'brand',
        'year',
        'plate_number',
        'stock_total',
        'photo_url',
        'facilities',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'is_available' => 'boolean',
            'year' => 'integer',
            'stock_total' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }
}
