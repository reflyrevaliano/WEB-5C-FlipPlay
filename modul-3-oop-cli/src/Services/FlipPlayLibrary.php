<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use InvalidArgumentException;

class FlipPlayLibrary
{
    /** @var array<string, Media> */
    private array $catalog = [];

    public function addMedia(Media $media): void
    {
        foreach ($this->catalog as $existing) {
            if (strcasecmp($existing->getTitle(), $media->getTitle()) === 0) {
                throw new InvalidArgumentException(
                    "Media dengan judul '{$media->getTitle()}' sudah terdaftar di katalog."
                );
            }
        }

        $this->catalog[$media->getId()] = $media;
    }

    /** @return Media[] */
    public function listAvailableMedia(): array
    {
        return array_values(array_filter(
            $this->catalog,
            static fn (Media $item): bool => $item->isAvailable()
        ));
    }

    /** @return Media[] */
    public function searchByTitle(string $keyword): array
    {
        $needle = strtolower(trim($keyword));
        if ($needle === '') {
            return $this->listAvailableMedia();
        }

        return array_values(array_filter(
            $this->catalog,
            static fn (Media $item): bool => str_contains(strtolower($item->getTitle()), $needle)
        ));
    }

    /** @return Media[] */
    public function filterByAura(string $aura): array
    {
        return array_values(array_filter(
            $this->catalog,
            static fn (Media $item): bool => strcasecmp($item->getAura(), $aura) === 0
        ));
    }

    public function getMediaDetail(string $id): ?Media
    {
        return $this->catalog[$id] ?? null;
    }

    public function saveToUserCollection(User $user, string $mediaId): string
    {
        $media = $this->getMediaDetail($mediaId);
        if ($media === null) {
            return "Gagal: Media dengan ID '{$mediaId}' tidak ditemukan.";
        }

        if (!$media->isAvailable()) {
            return "Gagal: Media '{$media->getTitle()}' sedang tidak tersedia.";
        }

        $added = $user->addToCollection($media);
        if (!$added) {
            return "Konflik (409): '{$media->getTitle()}' sudah ada di koleksi {$user->getName()}.";
        }

        return "Berhasil: '{$media->getTitle()}' ditambahkan ke koleksi {$user->getName()}.";
    }
}
