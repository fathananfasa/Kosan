<?php

namespace App\Http\Requests\Owner;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBulkRoomsRequest extends FormRequest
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
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['required', 'integer', 'exists:rooms,id'],
            'price_monthly' => ['nullable', 'integer', 'min:0'],
            'facilities_action' => ['required', Rule::in(['none', 'add', 'remove'])],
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
                $ids = array_map('intval', $this->input('room_ids', []));

                $owned = Room::query()
                    ->where('property_id', $property->id)
                    ->whereIn('id', $ids)
                    ->count();

                if ($owned !== count(array_unique($ids))) {
                    $validator->errors()->add('room_ids', 'Ada kamar yang bukan milik properti ini.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_ids.required' => 'Pilih minimal satu kamar.',
            'room_ids.min' => 'Pilih minimal satu kamar.',
        ];
    }
}
