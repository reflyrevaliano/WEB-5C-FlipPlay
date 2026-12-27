<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

abstract class Media
{
    protected string $id;
    protected string $title;
    protected string $genre;
    protected string $aura;
    protected int $releaseYear;
    protected float $rating;
    protected bool $available;

    public function __construct(
        string $id,
        string $title,
        string $genre,
        string $aura,
        int $releaseYear,
        float $rating = 8.0,
        bool $available = true
    ) {
        $this->setId($id);
        $this->setTitle($title);
        $this->setGenre($genre);
        $this->setAura($aura);
        $this->setReleaseYear($releaseYear);
        $this->setRating($rating);
        $this->available = $available;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getAura(): string
    {
        return $this->aura;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function setAvailability(bool $available): void
    {
        $this->available = $available;
    }

    private function setId(string $id): void
    {
        $trimmed = trim($id);
        if ($trimmed === '') {
            throw new InvalidArgumentException('ID media tidak boleh kosong.');
        }
        $this->id = $trimmed;
    }

    public function setTitle(string $title): void
    {
        $trimmed = trim($title);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Judul media tidak boleh kosong.');
        }
        $this->title = $trimmed;
    }

    public function setGenre(string $genre): void
    {
        $trimmed = trim($genre);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Genre media tidak boleh kosong.');
        }
        $this->genre = $trimmed;
    }

    public function setAura(string $aura): void
    {
        $allowedAuras = ['High Energy', 'Melancholy', 'Binge Mode'];
        if (!in_array($aura, $allowedAuras, true)) {
            throw new InvalidArgumentException(
                'Aura harus salah satu dari: ' . implode(', ', $allowedAuras) . '.'
            );
        }
        $this->aura = $aura;
    }

    public function setReleaseYear(int $year): void
    {
        if ($year < 1950 || $year > 2100) {
            throw new InvalidArgumentException('Tahun rilis harus berada di antara 1950 dan 2100.');
        }
        $this->releaseYear = $year;
    }

    public function setRating(float $rating): void
    {
        if ($rating < 0.0 || $rating > 10.0) {
            throw new InvalidArgumentException('Rating media harus berada di antara 0.0 dan 10.0.');
        }
        $this->rating = round($rating, 1);
    }

    abstract public function getCategoryLabel(): string;

    abstract public function getDetails(): string;
}
