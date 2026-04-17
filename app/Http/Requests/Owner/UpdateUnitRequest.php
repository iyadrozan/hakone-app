<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:50'],
            'type' => ['sometimes', 'required', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['available', 'occupied', 'maintenance'])],
            'floor' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:99'],
            'facilities' => ['sometimes', 'nullable', 'array'],
            'facilities.*' => ['sometimes', 'string', 'max:50'],
            'photo' => ['sometimes', 'nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama unit wajib diisi.',
            'name.string' => 'Nama unit harus berupa teks.',
            'name.max' => 'Nama unit maksimal 50 karakter.',
            'type.required' => 'Tipe unit wajib diisi.',
            'type.string' => 'Tipe unit harus berupa teks.',
            'type.max' => 'Tipe unit maksimal 50 karakter.',
            'description.string' => 'Deskripsi unit harus berupa teks.',
            'description.max' => 'Deskripsi unit maksimal 500 karakter.',
            'price.required' => 'Harga sewa wajib diisi.',
            'price.integer' => 'Harga sewa harus berupa angka bulat.',
            'price.min' => 'Harga sewa tidak boleh negatif',
            'status.required' => 'Status unit wajib dipilih.',
            'status.in' => 'Status unit yang dipilih tidak valid.',
            'floor.integer' => 'Lantai harus berupa angka bulat.',
            'floor.min' => 'Lantai minimal 1.',
            'floor.max' => 'Lantai maksimal 99.',
            'facilities.array' => 'Fasilitas harus berupa daftar.',
            'facilities.*.string' => 'Setiap fasilitas harus berupa teks',
            'facilities.*.max' => 'Setiap fasilitas maksimal 50 karakter.',
            'photo.file' => 'Foto unit harus berupa file.',
            'photo.mimes' => 'Foto unit harus berformat jpeg, jpg, png, atau webp.',
            'photo.max' => 'Ukuran foto unit maksimal 2 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama unit',
            'type' => 'tipe unit',
            'description' => 'deskripsi unit',
            'price' => 'harga sewa',
            'status' => 'status unit',
            'floor' => 'lantai',
            'facilities' => 'fasilitas',
            'facilities.*' => 'fasilitas',
            'photo' => 'foto unit',
        ];
    }
}
