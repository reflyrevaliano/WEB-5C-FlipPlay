<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->title) ? trim($this->title) : $this->title,
            'genre' => is_string($this->genre) ? trim($this->genre) : $this->genre,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255', 'unique:media,title'],
            'type' => ['required', 'string', 'in:anime,drama,manga,light_novel'],
            'genre' => ['required', 'string', 'max:255'],
            'aura' => ['required', 'string', Rule::in(Media::AURAS)],
            'release_year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'episodes_or_chapters' => ['nullable', 'integer', 'min:1', 'max:50000'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah ada di katalog FlipPlay.',
            'type.required' => 'Format media wajib dipilih.',
            'type.in' => 'Format harus salah satu dari: anime, drama, manga, light_novel.',
            'genre.required' => 'Genre media wajib diisi.',
            'aura.required' => 'Aura media wajib dipilih.',
            'aura.in' => 'Aura tidak valid. Pilih salah satu dari: '.implode(', ', Media::AURAS).'.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'release_year.integer' => 'Tahun rilis harus berupa angka.',
            'cover.image' => 'File cover harus berupa gambar.',
            'cover.mimes' => 'Format cover harus jpg, jpeg, png, atau webp.',
            'cover.max' => 'Ukuran cover maksimal 10 MB.',
        ];
    }
}
