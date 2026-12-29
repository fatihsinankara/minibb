<?php

namespace App\Models;

use App\Enums\AdPlacement;
use Database\Factories\AdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'placement', 'url', 'position', 'is_active', 'starts_at', 'ends_at'])]
class Ad extends Model
{
    /** @use HasFactory<AdFactory> */
    use HasFactory;

    /**
     * Ads that should be displayed right now.
     *
     * @param  Builder<Ad>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('position');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'placement' => AdPlacement::class,
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
