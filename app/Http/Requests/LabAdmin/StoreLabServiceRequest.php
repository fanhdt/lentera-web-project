<?php

namespace App\Http\Requests\LabAdmin;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isLabAdmin();
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'type'          => ['required', 'in:sewa,jasa'],

            // Sewa: wajib price_per_day & stock
            'price_per_day' => ['required_if:type,sewa', 'nullable', 'numeric', 'min:0'],
            'stock'         => ['required_if:type,sewa', 'nullable', 'integer', 'min:1'],

            // Jasa: price opsional
            'price'         => ['nullable', 'numeric', 'min:0'],

            // Jasa: external link opsional
            'external_link' => ['nullable', 'url', 'max:500'],

            'image'         => ['nullable', 'image', 'max:2048'],
            'is_active'     => ['boolean'],

            // ── TAMBAHKAN VALIDASI FIELD BARU DI SINI ──
            'duration'      => ['nullable', 'string', 'max:255'],
            'session_count' => ['nullable', 'integer', 'min:0'],
            'notes'         => ['nullable', 'string'],
            'equipment'     => ['nullable', 'string'], // Diterima sebagai string JSON dari form-data
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'             => 'Tipe layanan wajib dipilih.',
            'type.in'                   => 'Tipe layanan harus Sewa atau Jasa.',
            'price_per_day.required_if' => 'Harga per hari wajib diisi untuk layanan sewa.',
            'stock.required_if'         => 'Stok wajib diisi untuk layanan sewa.',
            'external_link.url'         => 'Format URL tidak valid.',
            'image.image'               => 'File harus berupa gambar.',
            'image.max'                 => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}