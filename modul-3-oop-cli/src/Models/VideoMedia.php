<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

class VideoMedia extends Media
{
    private string $kind;
    private int $episodes;
    private string $studio;

    public function __construct(
        string $id,
        string $title,
        string $kind,
        string $genre,
        string $aura,
        int $releaseYear,
        int $episodes,
        string $studio,
        float $rating = 8.0,
        bool $available = true
    ) {
        parent::__construct($id, $title, $genre, $aura, $releaseYear, $rating, $available);
        $this->setKind($kind);
        $this->setEpisodes($episodes);
        $this->studio = trim($studio) !== '' ? trim($studio) : 'Unknown Studio';
    }

    private function setKind(string $kind): void
    {
        $allowed = ['Anime', 'Drama'];
        if (!in_array($kind, $allowed, true)) {
            throw new InvalidArgumentException('Jenis VideoMedia harus Anime atau Drama.');
        }
        $this->kind = $kind;
    }

    public function setEpisodes(int $episodes): void
    {
        if ($episodes < 1) {
            throw new InvalidArgumentException('Jumlah episode minimal 1.');
        }
        $this->episodes = $episodes;
    }

    public function getCategoryLabel(): string
    {
        return "Streaming Video [{$this->kind}]";
    }

    public function getDetails(): string
    {
        $status = $this->available ? 'Tersedia' : 'Arsip';

        return sprintf(
            "[%s] %s (%d) | %s | Genre: %s | Aura: %s | %d Episode | Studio: %s | Rating: %.1f | Status: %s",
            $this->id,
            $this->title,
            $this->releaseYear,
            $this->getCategoryLabel(),
            $this->genre,
            $this->aura,
            $this->episodes,
            $this->studio,
            $this->rating,
            $status
        );
    }
}
