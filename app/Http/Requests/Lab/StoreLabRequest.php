<?php
// app/Http/Requests/Lab/StoreLabRequest.php

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hanya super_admin yang bisa lewat middleware,
        // tapi double-check tidak ada salahnya
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['required', 'string', 'max:50', 'unique:labs,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image'       => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],// Maksimal 2MB
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'address'     => ['nullable', 'string', 'max:500'],
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lab wajib diisi.',
            'code.required' => 'Kode lab wajib diisi.',
            'code.unique'   => 'Kode lab sudah digunakan.',
            'logo.image'    => 'File harus berupa gambar.',
            'logo.max'      => 'Ukuran logo maksimal 2MB.',
        ];
    }
}
