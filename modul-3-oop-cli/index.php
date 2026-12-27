<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Models\ReadingMedia;
use App\Models\User;
use App\Models\VideoMedia;
use App\Services\FlipPlayLibrary;

echo "=============================================================\n";
echo "   FLIPPLAY OOP BACKEND ENGINE SIMULATION (MODUL 3 - PHP 8)  \n";
echo "=============================================================\n\n";

$library = new FlipPlayLibrary();

$creator = new User('USR-01', 'Naira Studio', 'creator@flipplay.test', 'creator');
$viewer = new User('USR-02', 'Revaliano', 'user@flipplay.test', 'user');

echo "[1] Menambahkan Media ke Library FlipPlay...\n";
$mediaItems = [
    new VideoMedia(
        id: 'FP-001',
        title: 'Solo Leveling: Arise',
        kind: 'Anime',
        genre: 'Action, Fantasy',
        aura: 'High Energy',
        releaseYear: 2024,
        episodes: 25,
        studio: 'A-1 Pictures',
        rating: 8.9
    ),
    new VideoMedia(
        id: 'FP-002',
        title: 'Moving',
        kind: 'Drama',
        genre: 'Sci-Fi, Thriller',
        aura: 'Binge Mode',
        releaseYear: 2023,
        episodes: 20,
        studio: 'Studio&New',
        rating: 9.1
    ),
    new ReadingMedia(
        id: 'FP-003',
        title: 'Frieren: Beyond Journey\'s End',
        kind: 'Manga',
        genre: 'Adventure, Drama',
        aura: 'Melancholy',
        releaseYear: 2020,
        chapters: 138,
        author: 'Kanehito Yamada',
        rating: 9.3
    ),
    new ReadingMedia(
        id: 'FP-004',
        title: '86 -Eighty Six-',
        kind: 'Light Novel',
        genre: 'Mecha, Military',
        aura: 'Melancholy',
        releaseYear: 2017,
        chapters: 13,
        author: 'Asato Asato',
        rating: 9.0
    ),
];

foreach ($mediaItems as $item) {
    $library->addMedia($item);
    echo " + Ditambahkan: {$item->getTitle()} -> {$item->getCategoryLabel()}\n";
}

echo "\n[1b] Menguji Encapsulation (validasi input tidak valid)...\n";
try {
    $invalid = new VideoMedia('FP-ERR', 'Invalid Show', 'Anime', 'Action', 'High Energy', 2025, 12, 'Test', 15.0);
} catch (InvalidArgumentException $e) {
    echo " ! Validasi tertangkap aman: {$e->getMessage()}\n";
}

echo "\n[2] Daftar Seluruh Media Tersedia (Polymorphism Details):\n";
foreach ($library->listAvailableMedia() as $item) {
    echo " - {$item->getDetails()}\n";
}

echo "\n[3] Pencarian Media Berdasarkan Judul ('Frieren'):\n";
foreach ($library->searchByTitle('Frieren') as $found) {
    echo " * Ditemukan: {$found->getDetails()}\n";
}

echo "\n[3b] Filter Aura-Based Discovery ('Melancholy'):\n";
foreach ($library->filterByAura('Melancholy') as $auraItem) {
    echo " * Aura Match: {$auraItem->getTitle()} ({$auraItem->getCategoryLabel()})\n";
}

echo "\n[4] Detail Media ID 'FP-002':\n";
$detail = $library->getMediaDetail('FP-002');
echo $detail !== null ? " -> {$detail->getDetails()}\n" : " -> Media tidak ditemukan.\n";

echo "\n[5] Mengelola Koleksi Pribadi Pengguna ({$viewer->getName()} | role: {$viewer->getRole()}):\n";
echo " - " . $library->saveToUserCollection($viewer, 'FP-001') . "\n";
echo " - " . $library->saveToUserCollection($viewer, 'FP-003') . "\n";
echo " - " . $library->saveToUserCollection($viewer, 'FP-001') . "\n";
echo " - " . $library->saveToUserCollection($viewer, 'FP-999') . "\n";

echo "\nDaftar Koleksi {$viewer->getName()} saat ini:\n";
foreach ($viewer->getCollection() as $collected) {
    echo " # [{$collected->getId()}] {$collected->getTitle()} ({$collected->getCategoryLabel()})\n";
}

echo "\nMenghapus 'FP-001' dari koleksi...\n";
$viewer->removeFromCollection('FP-001');
echo "Sisa koleksi {$viewer->getName()}: " . count($viewer->getCollection()) . " item.\n";
echo "Creator aktif terdaftar: {$creator->getName()} ({$creator->getEmail()})\n";
echo "=============================================================\n";
