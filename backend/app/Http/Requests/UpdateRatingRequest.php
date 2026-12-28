<?php

namespace App\Http\Requests;

use App\Models\Rating;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:'.Rating::MIN_SCORE, 'max:'.Rating::MAX_SCORE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'score.required' => 'Nilai rating wajib diisi.',
            'score.integer' => 'Nilai rating harus berupa bilangan bulat.',
            'score.min' => 'Nilai rating minimal '.Rating::MIN_SCORE.'.',
            'score.max' => 'Nilai rating maksimal '.Rating::MAX_SCORE.'.',
        ];
    }
}
