<?php

namespace App\Http\Requests\Owner;

use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $property = $this->route('property');

        return $user?->isOwner() === true
            && $property instanceof Property
            && $property->owner_id === $user->id;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('status')) {
            return;
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Property|int|string|null $property */
        $property = $this->route('property');
        $propertyId = $property instanceof Property ? $property->getKey() : $property;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150', Rule::unique('properties', 'name')->ignore($propertyId)],
            'property_type_id' => ['sometimes', 'nullable', 'exists:property_types,id'],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'city' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'cover_image' => ['sometimes', 'nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'status' => ['sometimes', 'required', Rule::in([Property::STATUS_ACTIVE, Property::STATUS_INACTIVE])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama properti wajib diisi.',
            'name.string' => 'Nama properti harus berupa teks.',
            'name.max' => 'Nama properti maksimal 150 karakter.',
            'name.unique' => 'Nama properti sudah digunakan.',
            'property_type_id.exists' => 'Tipe properti yang dipilih tidak valid.',
            'address.required' => 'Alamat wajib diisi.',
            'address.string' => 'Alamat harus berupa teks.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'city.required' => 'Kota wajib diisi.',
            'city.string' => 'Kota harus berupa teks.',
            'city.max' => 'Kota maksimal 100 karakter.',
            'description.string' => 'Deskripsi harus berupa teks.',
            'description.max' => 'Deskripsi maksimal 2000 karakter.',
            'cover_image.file' => 'Cover image harus berupa file.',
            'cover_image.mimes' => 'Cover image harus berformat jpeg, jpg, png, atau webp.',
            'cover_image.max' => 'Ukuran cover image maksimal 2 MB.',
            'status.required' => 'Status properti wajib dipilih.',
            'status.in' => 'Status properti yang dipilih tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama properti',
            'property_type_id' => 'tipe properti',
            'address' => 'alamat',
            'city' => 'kota',
            'description' => 'deskripsi',
            'cover_image' => 'cover image',
            'status' => 'status properti',
        ];
    }
}
