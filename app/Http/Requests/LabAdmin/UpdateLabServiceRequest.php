<?php

namespace App\Http\Requests\LabAdmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLabServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isLabAdmin();
    }

    public function rules(): array
    {
        return (new StoreLabServiceRequest())->rules();
    }

    public function messages(): array
    {
        return (new StoreLabServiceRequest())->messages();
    }
}
