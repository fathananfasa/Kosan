<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'property_id',
    'name',
    'price_monthly',
    'size_m2',
    'description',
    'status',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'size_m2' => 'integer',
            'status' => RoomStatus::class,
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)->orderBy('sort');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', RoomStatus::Available->value);
    }

    /**
     * Kriteria katalog dievaluasi pada satu kamar yang sama.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeMatchingFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->where('status', RoomStatus::Available->value)
            ->when(isset($filters['min_price']), fn (Builder $query) => $query->where('price_monthly', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn (Builder $query) => $query->where('price_monthly', '<=', $filters['max_price']))
            ->when(! empty($filters['facilities']), function (Builder $query) use ($filters): void {
                foreach ($filters['facilities'] as $facilityId) {
                    $query->whereHas('facilities', fn (Builder $facility) => $facility->whereKey($facilityId));
                }
            });
    }
}
