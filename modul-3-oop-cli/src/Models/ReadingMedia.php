<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

class ReadingMedia extends Media
{
    private string $kind;
    private int $chapters;
    private string $author;

    public function __construct(
        string $id,
        string $title,
        string $kind,
        string $genre,
        string $aura,
        int $releaseYear,
        int $chapters,
        string $author,
        float $rating = 8.0,
        bool $available = true
    ) {
        parent::__construct($id, $title, $genre, $aura, $releaseYear, $rating, $available);
        $this->setKind($kind);
        $this->setChapters($chapters);
        $this->author = trim($author) !== '' ? trim($author) : 'Unknown Author';
    }

    private function setKind(string $kind): void
    {
        $allowed = ['Manga', 'Light Novel'];
        if (!in_array($kind, $allowed, true)) {
            throw new InvalidArgumentException('Jenis ReadingMedia harus Manga atau Light Novel.');
        }
        $this->kind = $kind;
    }

    public function setChapters(int $chapters): void
    {
        if ($chapters < 1) {
            throw new InvalidArgumentException('Jumlah chapter/volume minimal 1.');
        }
        $this->chapters = $chapters;
    }

    public function getCategoryLabel(): string
    {
        return "Digital Reading [{$this->kind}]";
    }

    public function getDetails(): string
    {
        $status = $this->available ? 'Tersedia' : 'Arsip';

        return sprintf(
            "[%s] %s (%d) | %s | Genre: %s | Aura: %s | %d Chapter/Vol | Penulis: %s | Rating: %.1f | Status: %s",
            $this->id,
            $this->title,
            $this->releaseYear,
            $this->getCategoryLabel(),
            $this->genre,
            $this->aura,
            $this->chapters,
            $this->author,
            $this->rating,
            $status
        );
    }
}
