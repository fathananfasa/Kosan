<?php

namespace App\Http\Requests\Owner;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBulkRoomsRequest extends FormRequest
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
            'prefix' => ['required', 'string', 'max:50'],
            'start_number' => ['required', 'integer', 'min:1', 'max:9999'],
            'count' => ['required', 'integer', 'min:1', 'max:50'],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'size_m2' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $property = $this->route('property');

                $conflicts = Room::query()
                    ->where('property_id', $property->id)
                    ->whereIn('name', $this->roomNames())
                    ->pluck('name');

                if ($conflicts->isNotEmpty()) {
                    $validator->errors()->add(
                        'count',
                        'Nama kamar berikut sudah ada: '.$conflicts->join(', ').'.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    public function roomNames(): array
    {
        $prefix = trim((string) $this->input('prefix'));
        $start = (int) $this->input('start_number');
        $count = (int) $this->input('count');

        $names = [];
        for ($i = 0; $i < $count; $i++) {
            $names[] = $prefix.' '.($start + $i);
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prefix.required' => 'Prefix nama kamar wajib diisi.',
            'start_number.required' => 'Nomor awal wajib diisi.',
            'count.required' => 'Jumlah kamar wajib diisi.',
            'count.min' => 'Jumlah kamar minimal 1.',
            'count.max' => 'Jumlah kamar maksimal 50.',
        ];
    }
}
