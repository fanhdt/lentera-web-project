<?php

namespace App\Http\Requests\LabAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isLabAdmin();
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(['processing', 'completed', 'cancelled']),
                // Lab admin hanya boleh set ke 3 status ini
                // 'paid' diset otomatis oleh webhook Midtrans
            ],
            'lab_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
