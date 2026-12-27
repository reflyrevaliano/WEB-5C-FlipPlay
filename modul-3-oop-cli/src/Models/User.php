<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

class User
{
    private string $userId;
    private string $name;
    private string $email;
    private string $role;

    /** @var array<string, Media> */
    private array $collection = [];

    public function __construct(
        string $userId,
        string $name,
        string $email,
        string $role = 'user'
    ) {
        $this->setUserId($userId);
        $this->setName($name);
        $this->setEmail($email);
        $this->setRole($role);
    }

    private function setUserId(string $userId): void
    {
        $trimmed = trim($userId);
        if ($trimmed === '') {
            throw new InvalidArgumentException('ID pengguna tidak boleh kosong.');
        }
        $this->userId = $trimmed;
    }

    public function setName(string $name): void
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Nama pengguna tidak boleh kosong.');
        }
        $this->name = $trimmed;
    }

    public function setEmail(string $email): void
    {
        $trimmed = strtolower(trim($email));
        if (!filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email pengguna tidak valid.');
        }
        $this->email = $trimmed;
    }

    private function setRole(string $role): void
    {
        if (!in_array($role, ['user', 'creator'], true)) {
            throw new InvalidArgumentException('Role pengguna hanya boleh "user" atau "creator".');
        }
        $this->role = $role;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function addToCollection(Media $media): bool
    {
        if (isset($this->collection[$media->getId()])) {
            return false;
        }

        $this->collection[$media->getId()] = $media;

        return true;
    }

    public function removeFromCollection(string $mediaId): bool
    {
        if (!isset($this->collection[$mediaId])) {
            return false;
        }

        unset($this->collection[$mediaId]);

        return true;
    }

    /** @return Media[] */
    public function getCollection(): array
    {
        return array_values($this->collection);
    }
}
