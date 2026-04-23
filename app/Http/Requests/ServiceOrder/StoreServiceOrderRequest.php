<?php

namespace App\Http\Requests\ServiceOrder;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.lab_service_id'    => ['required', 'integer', 'exists:lab_services,id'],
            'items.*.quantity'          => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.days'              => ['nullable', 'integer', 'min:1', 'max:365'],
            'notes'                     => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'                => 'Pilih minimal satu layanan.',
            'items.*.lab_service_id.exists' => 'Layanan tidak ditemukan.',
            'items.*.quantity.min'          => 'Jumlah minimal 1.',
            'items.*.days.min'              => 'Jumlah hari minimal 1.',
            'items.*.days.max'              => 'Jumlah hari maksimal 365.',
        ];
    }
}
