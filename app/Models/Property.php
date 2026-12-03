<?php

namespace App\Models;

use App\Enums\GenderType;
use App\Enums\PropertyType;
use App\Enums\RoomStatus;
use Closure;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_id',
    'name',
    'slug',
    'type',
    'gender_type',
    'description',
    'address',
    'city',
    'district',
    'latitude',
    'longitude',
    'contact_whatsapp',
    'is_published',
])]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PropertyType::class,
            'gender_type' => GenderType::class,
            'is_published' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Filter katalog dinilai per kamar: satu kamar harus memenuhi semua kriteria.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeCatalog(Builder $query, array $filters): Builder
    {
        $roomFilter = $this->catalogRoomFilter($filters);

        $query
            ->published()
            ->when(filled($filters['city'] ?? null), function (Builder $query) use ($filters): void {
                $term = '%'.mb_strtolower(trim($filters['city'])).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->whereRaw('LOWER(city) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(district) LIKE ?', [$term]);
                });
            })
            ->when(filled($filters['type'] ?? null), fn (Builder $query) => $query->where('type', $filters['type']))
            ->when(filled($filters['gender_type'] ?? null), fn (Builder $query) => $query->where('gender_type', $filters['gender_type']));

        if ($this->hasRoomFilters($filters)) {
            $query->whereHas('rooms', $roomFilter);
        }

        $query
            ->withMin(['rooms as catalog_min_price' => $roomFilter], 'price_monthly')
            ->withCount(['rooms as catalog_available_count' => $roomFilter]);

        return $this->applyCatalogSort($query, $filters['sort'] ?? null);
    }

    public function whatsappUrl(): string
    {
        $number = preg_replace('/\D+/', '', $this->contact_whatsapp) ?? '';

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62'.$number;
        }

        return 'https://wa.me/'.$number;
    }

    public function coverPhotoPath(): ?string
    {
        return $this->rooms
            ->flatMap(fn (Room $room) => $room->photos)
            ->first()?->path;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function catalogRoomFilter(array $filters): Closure
    {
        return function (Builder $query) use ($filters): void {
            $query->where('status', RoomStatus::Available->value)
                ->when(isset($filters['min_price']), fn (Builder $query) => $query->where('price_monthly', '>=', $filters['min_price']))
                ->when(isset($filters['max_price']), fn (Builder $query) => $query->where('price_monthly', '<=', $filters['max_price']))
                ->when(! empty($filters['facilities']), function (Builder $query) use ($filters): void {
                    foreach ($filters['facilities'] as $facilityId) {
                        $query->whereHas('facilities', fn (Builder $facility) => $facility->whereKey($facilityId));
                    }
                });
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function hasRoomFilters(array $filters): bool
    {
        return isset($filters['min_price'])
            || isset($filters['max_price'])
            || ! empty($filters['facilities']);
    }

    private function applyCatalogSort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query
                ->orderByRaw('catalog_min_price IS NULL')
                ->orderBy('catalog_min_price')
                ->orderBy('id'),
            'price_desc' => $query
                ->orderByRaw('catalog_min_price IS NULL')
                ->orderByDesc('catalog_min_price')
                ->orderByDesc('id'),
            default => $query->latest('created_at')->latest('id'),
        };
    }
}
