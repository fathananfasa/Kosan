<?php

namespace App\Http\Requests;

use App\Enums\GenderType;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'city' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'type' => ['nullable', Rule::enum(PropertyType::class)],
            'gender_type' => ['nullable', Rule::enum(GenderType::class)],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $data = $this->validated();

        $filters = array_filter([
            'city' => $data['city'] ?? null,
            'type' => $data['type'] ?? null,
            'gender_type' => $data['gender_type'] ?? null,
            'sort' => $data['sort'] ?? null,
        ], fn (mixed $value): bool => filled($value));

        foreach (['min_price', 'max_price'] as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                $filters[$key] = (int) $data[$key];
            }
        }

        if (! empty($data['facilities'])) {
            $filters['facilities'] = array_values(array_unique(array_map('intval', $data['facilities'])));
        }

        return $filters;
    }
}
