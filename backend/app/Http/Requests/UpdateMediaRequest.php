<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];
        if ($this->has('title') && is_string($this->title)) {
            $updates['title'] = trim($this->title);
        }
        if ($this->has('genre') && is_string($this->genre)) {
            $updates['genre'] = trim($this->genre);
        }
        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Gunakan rule 'sometimes' untuk mendukung PATCH parsial maupun update via _method=PATCH (Modul 4 & 6).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $media = $this->route('media');

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('media', 'title')->ignore($media),
            ],
            'type' => ['sometimes', 'required', 'string', 'in:anime,drama,manga,light_novel'],
            'genre' => ['sometimes', 'required', 'string', 'max:255'],
            'aura' => ['sometimes', 'required', 'string', Rule::in(Media::AURAS)],
            'release_year' => ['sometimes', 'required', 'integer', 'min:1950', 'max:2100'],
            'episodes_or_chapters' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:50000'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media tidak boleh kosong.',
            'title.unique' => 'Judul media sudah digunakan konten lain.',
            'type.in' => 'Format harus anime, drama, manga, atau light_novel.',
            'aura.in' => 'Aura tidak valid. Pilih salah satu dari: '.implode(', ', Media::AURAS).'.',
            'cover.image' => 'File cover harus berupa gambar.',
            'cover.mimes' => 'Format cover harus jpg, jpeg, png, atau webp.',
            'cover.max' => 'Ukuran cover maksimal 10 MB.',
        ];
    }
}
