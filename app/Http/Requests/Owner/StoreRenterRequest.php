<?php

namespace App\Http\Requests\Owner;

use App\Models\Renter;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRenterRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:20'],
            'unit_id' => ['required', 'exists:units,id'],
            'id_card_number' => ['nullable', 'string', 'max:20'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $email = (string) $this->input('email', '');

            if ($email === '') {
                return;
            }

            $existingUser = User::query()->where('email', $email)->first();

            if ($existingUser === null && blank($this->input('password'))) {
                $validator->errors()->add('password', 'Password wajib diisi untuk akun baru.');

                return;
            }

            if ($existingUser?->isOwner()) {
                $validator->errors()->add('email', 'Email ini sudah dipakai akun owner dan tidak bisa digunakan sebagai penyewa.');

                return;
            }

            if ($existingUser !== null) {
                $hasActiveRenter = Renter::query()
                    ->where('user_id', $existingUser->id)
                    ->where('is_active', true)
                    ->exists();

                if ($hasActiveRenter) {
                    $validator->errors()->add('email', 'User dengan email ini masih terdaftar sebagai penyewa aktif.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama penyewa wajib diisi.',
            'name.string' => 'Nama penyewa harus berupa teks.',
            'name.max' => 'Nama penyewa maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.string' => 'Password harus berupa teks.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'unit_id.required' => 'Unit wajib dipilih.',
            'unit_id.exists' => 'Unit yang dipilih tidak valid.',
            'id_card_number.string' => 'Nomor KTP harus berupa teks.',
            'id_card_number.max' => 'Nomor KTP maksimal 20 karakter.',
            'emergency_contact_name.string' => 'Nama kontak darurat harus berupa teks.',
            'emergency_contact_name.max' => 'Nama kontak darurat maksimal 100 karakter.',
            'emergency_contact_phone.string' => 'Nomor kontak darurat harus berupa teks.',
            'emergency_contact_phone.max' => 'Nomor kontak darurat maksimal 20 karakter.',
            'start_date.required' => 'Tanggal mulai sewa wajib diisi.',
            'start_date.date' => 'Tanggal mulai sewa harus berupa tanggal yang valid.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama penyewa',
            'email' => 'email',
            'password' => 'password',
            'password_confirmation' => 'konfirmasi password',
            'phone' => 'nomor telepon',
            'unit_id' => 'unit',
            'id_card_number' => 'nomor KTP',
            'emergency_contact_name' => 'nama kontak darurat',
            'emergency_contact_phone' => 'nomor kontak darurat',
            'start_date' => 'tanggal mulai sewa',
            'notes' => 'catatan',
        ];
    }
}
