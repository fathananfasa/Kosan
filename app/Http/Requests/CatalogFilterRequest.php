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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'city' => 'lokasi',
            'min_price' => 'harga minimum',
            'max_price' => 'harga maksimum',
            'type' => 'tipe',
            'gender_type' => 'jenis penghuni',
            'facilities' => 'fasilitas',
            'facilities.*' => 'fasilitas',
            'sort' => 'urutan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte' => 'Harga maksimum harus lebih besar atau sama dengan harga minimum.',
            'min_price.integer' => 'Harga minimum harus berupa angka.',
            'max_price.integer' => 'Harga maksimum harus berupa angka.',
            'min_price.min' => 'Harga minimum tidak boleh negatif.',
            'max_price.min' => 'Harga maksimum tidak boleh negatif.',
            'type.enum' => 'Tipe properti tidak valid.',
            'gender_type.enum' => 'Jenis penghuni tidak valid.',
            'sort.in' => 'Urutan tidak valid.',
            'facilities.array' => 'Fasilitas tidak valid.',
            'facilities.*.integer' => 'Fasilitas tidak valid.',
            'facilities.*.exists' => 'Fasilitas tidak ditemukan.',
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
