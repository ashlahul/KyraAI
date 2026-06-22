<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model implements HasAvatar, HasName
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'business_type',
        'whatsapp_number',
        'operational_hours',
        'operational_hours_text',
        'address',
        'pickup_info',
        'payment_methods',
        'logo_url',
        'subscription_plan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'operational_hours' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->logo_url;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function bookingIntents(): HasMany
    {
        return $this->hasMany(BookingIntent::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
