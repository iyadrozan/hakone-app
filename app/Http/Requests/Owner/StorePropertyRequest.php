<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'property_type_id' => ['nullable', 'exists:property_types,id'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover_image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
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
