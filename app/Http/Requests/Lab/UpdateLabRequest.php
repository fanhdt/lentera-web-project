<?php
// app/Http/Requests/Lab/UpdateLabRequest.php

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('super_admin');
    }

    public function rules(): array
{
    return [
        'name'          => 'required|string|max:255',
        'description'   => 'nullable|string',
        'type'          => 'required|in:jasa,sewa',
        'price'         => 'nullable|numeric|min:0',
        'price_per_day' => 'nullable|numeric|min:0',
        'stock'         => 'nullable|integer|min:0',
        'external_link' => 'nullable|url|max:255',
        'image'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        'is_active'     => 'boolean',
        
        // --- TAMBAHKAN BAGIAN INI AGAR DATA TIDAK DIBUANG ---
        'duration'      => 'nullable|string|max:100',
        'session_count' => 'nullable|integer|min:1',
        'notes'         => 'nullable|string',
        'equipment'     => 'nullable|array',
        'equipment.*'   => 'string', // Memastikan isi array equipment berupa teks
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
