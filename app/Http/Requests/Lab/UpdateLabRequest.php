<?php
// app/Http/Requests/Lab/UpdateLabRequest.php

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        // ignore unique check untuk lab yang sedang diedit
        $labId = $this->route('lab')->id;

        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['required', 'string', 'max:50', "unique:labs,code,{$labId}"],
            'description' => ['nullable', 'string', 'max:1000'],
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
