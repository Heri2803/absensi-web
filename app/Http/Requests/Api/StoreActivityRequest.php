<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreActivityRequest extends FormRequest
{
    /**
     * Maksimal segmen per batch. Extension mengirim berkala; batch raksasa
     * kemungkinan payload rusak atau upaya membanjiri server.
     */
    public const MAX_SEGMENTS = 500;

    public function authorize(): bool
    {
        // Ability token diperiksa di middleware route; di sini cukup pastikan
        // ada user terautentikasi.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'segments' => ['required', 'array', 'min:1', 'max:'.self::MAX_SEGMENTS],
            'segments.*.domain' => ['required', 'string', 'max:191'],
            'segments.*.started_at' => ['required', 'date'],
            'segments.*.ended_at' => ['required', 'date', 'after_or_equal:segments.*.started_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'segments.max' => 'Terlalu banyak segmen dalam satu kiriman (maksimal '.self::MAX_SEGMENTS.').',
        ];
    }
}
