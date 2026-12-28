<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    use HasFactory;

    /**
     * Daftar 13 Aura resmi FlipPlay (3 aura awal + 10 aura tambahan) sebagai single source of truth.
     *
     * @var list<string>
     */
    public const AURAS = [
        'High Energy',
        'Melancholy',
        'Binge Mode',
        'Cozy Comfort',
        'Mind-Bending',
        'Heartwarming',
        'Dark Suspense',
        'Epic Quest',
        'Late Night Chill',
        'Plot Twist',
        'Nostalgic',
        'Laugh Out Loud',
        'Healing',
    ];

    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'title',
        'type',
        'genre',
        'aura',
        'release_year',
        'episodes_or_chapters',
        'rating',
        'synopsis',
        'cover_path',
    ];

    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'episodes_or_chapters' => 'integer',
            'rating' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        if (str_starts_with($this->cover_path, 'http://') || str_starts_with($this->cover_path, 'https://')) {
            return $this->cover_path;
        }

        return url('storage/' . ltrim($this->cover_path, '/'));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $trimmed = trim((string) $term);
        if ($trimmed === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($trimmed) {
            $q->where('title', 'like', '%' . $trimmed . '%')
                ->orWhere('genre', 'like', '%' . $trimmed . '%');
        });
    }

    public function scopeFilterType(Builder $query, ?string $type): Builder
    {
        $trimmed = trim((string) $type);
        if ($trimmed === '') {
            return $query;
        }

        return $query->where('type', $trimmed);
    }

    public function scopeFilterAura(Builder $query, ?string $aura): Builder
    {
        $trimmed = trim((string) $aura);
        if ($trimmed === '') {
            return $query;
        }

        return $query->where('aura', $trimmed);
    }
}
