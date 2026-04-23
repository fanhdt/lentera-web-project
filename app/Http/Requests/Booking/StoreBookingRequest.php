<?php
// app/Http/Requests/Booking/StoreBookingRequest.php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'date'                      => ['required', 'date', 'after_or_equal:today'],
            'start_time'                => ['required', 'date_format:H:i'],
            'end_time'                  => ['required', 'date_format:H:i', 'after:start_time'],
            'type'                      => ['required', 'in:free,paid'],
            'purpose'                   => ['required', 'string', 'max:255'],
            'notes'                     => ['nullable', 'string'],
            'items'                     => ['nullable', 'array'],
            'items.*.lab_item_id'       => ['required_with:items', 'exists:lab_items,id'],
            'items.*.quantity'          => ['required_with:items', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required'       => 'Tanggal wajib diisi.',
            'date.after_or_equal' => 'Tanggal tidak boleh kurang dari hari ini.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required'   => 'Jam selesai wajib diisi.',
            'end_time.after'      => 'Jam selesai harus setelah jam mulai.',
            'type.required'       => 'Tipe booking wajib dipilih.',
            'purpose.required'    => 'Keperluan wajib diisi.',
        ];
    }
}
