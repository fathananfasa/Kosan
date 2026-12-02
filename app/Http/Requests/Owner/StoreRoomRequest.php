<?php

namespace App\Http\Requests\Owner;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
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
        /** @var Property $property */
        $property = $this->route('property');
        /** @var Room|null $room */
        $room = $this->route('room');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('rooms', 'name')
                    ->where('property_id', $property->id)
                    ->ignore($room?->id),
            ],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'size_m2' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(RoomStatus::class)],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kamar wajib diisi.',
            'name.unique' => 'Nama kamar sudah dipakai di properti ini.',
            'price_monthly.required' => 'Harga bulanan wajib diisi.',
            'price_monthly.integer' => 'Harga harus berupa angka bulat rupiah.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Foto harus berformat jpg, png, atau webp.',
            'photos.*.max' => 'Ukuran foto maksimal 4 MB.',
        ];
    }
}
