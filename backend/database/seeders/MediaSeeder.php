<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureDefaultCoverAssets();

        $creator = User::query()->where('email', 'creator@flipplay.test')->first();
        $viewer = User::query()->where('email', 'user@flipplay.test')->first();

        $items = [
            [
                'title' => 'Solo Leveling: Arise',
                'type' => 'anime',
                'genre' => 'Action, Fantasy',
                'aura' => 'High Energy',
                'release_year' => 2024,
                'episodes_or_chapters' => 25,
                'rating' => 8.9,
                'synopsis' => 'Sung Jinwoo bangkit dari pemburu terlemah menjadi Shadow Monarch untuk menaklukkan dungeon paling mematikan.',
                'cover_path' => 'covers/anime.svg',
            ],
            [
                'title' => 'Moving',
                'type' => 'drama',
                'genre' => 'Sci-Fi, Thriller',
                'aura' => 'Binge Mode',
                'release_year' => 2023,
                'episodes_or_chapters' => 20,
                'rating' => 9.1,
                'synopsis' => 'Tiga remaja pewaris kekuatan super tersembunyi berjuang melindungi keluarga mereka dari agen rahasia.',
                'cover_path' => 'covers/drama.svg',
            ],
            [
                'title' => "Frieren: Beyond Journey's End",
                'type' => 'manga',
                'genre' => 'Adventure, Drama',
                'aura' => 'Melancholy',
                'release_year' => 2020,
                'episodes_or_chapters' => 138,
                'rating' => 9.3,
                'synopsis' => 'Setelah mengalahkan Raja Iblis, penyihir elf abadi Frieren menapaki perjalanan memahami makna hidup manusia.',
                'cover_path' => 'covers/manga.svg',
            ],
            [
                'title' => '86 -Eighty Six-',
                'type' => 'light_novel',
                'genre' => 'Mecha, Military',
                'aura' => 'Melancholy',
                'release_year' => 2017,
                'episodes_or_chapters' => 13,
                'rating' => 9.0,
                'synopsis' => 'Kisah skuadron tempur tanpa nama di garis depan peperangan dan perwira pengendalinya di balik layar.',
                'cover_path' => 'covers/light-novel.svg',
            ],
            [
                'title' => 'Dandadan',
                'type' => 'anime',
                'genre' => 'Action, Supernatural, Comedy',
                'aura' => 'High Energy',
                'release_year' => 2024,
                'episodes_or_chapters' => 12,
                'rating' => 8.7,
                'synopsis' => 'Pertemuan tak terduga antara pemuja alien dan pemercaya hantu dalam petualangan okultisme penuh aksi.',
                'cover_path' => 'covers/anime.svg',
            ],
            [
                'title' => 'When Life Gives You Tangerines',
                'type' => 'drama',
                'genre' => 'Romance, Slice of Life',
                'aura' => 'Melancholy',
                'release_year' => 2025,
                'episodes_or_chapters' => 16,
                'rating' => 9.2,
                'synopsis' => 'Perjalanan hidup Ae-sun dan Gwan-sik melintasi empat musim di Pulau Jeju yang penuh keteguhan.',
                'cover_path' => 'covers/drama.svg',
            ],
            [
                'title' => 'Sakamoto Days',
                'type' => 'manga',
                'genre' => 'Action, Comedy',
                'aura' => 'Binge Mode',
                'release_year' => 2020,
                'episodes_or_chapters' => 195,
                'rating' => 8.6,
                'synopsis' => 'Mantan pembunuh bayaran legendaris kini mengelola toko kelontong demi melindungi keluarga kecilnya.',
                'cover_path' => 'covers/manga.svg',
            ],
            [
                'title' => 'The Apothecary Diaries',
                'type' => 'light_novel',
                'genre' => 'Mystery, Historical',
                'aura' => 'Binge Mode',
                'release_year' => 2014,
                'episodes_or_chapters' => 15,
                'rating' => 9.0,
                'synopsis' => 'Maomao, seorang peracik obat cerdas, memecahkan misteri racun dan intrik di dalam istana kekaisaran.',
                'cover_path' => 'covers/light-novel.svg',
            ],
        ];

        $seededMedia = [];
        foreach ($items as $item) {
            $item['user_id'] = $creator?->id;
            $seededMedia[] = Media::updateOrCreate(
                ['title' => $item['title']],
                $item
            );
        }

        if ($viewer && count($seededMedia) >= 2) {
            $viewer->collections()->syncWithoutDetaching([
                $seededMedia[0]->id,
                $seededMedia[2]->id,
            ]);
        }
    }

    private function ensureDefaultCoverAssets(): void
    {
        $covers = [
            'covers/anime.svg' => ['#4f46e5', '#06b6d4', 'ANIME STREAM', 'FlipPlay Anime'],
            'covers/drama.svg' => ['#db2777', '#f59e0b', 'ASIAN DRAMA', 'FlipPlay Drama'],
            'covers/manga.svg' => ['#059669', '#14b8a6', 'DIGITAL MANGA', 'FlipPlay Manga'],
            'covers/light-novel.svg' => ['#d97706', '#ea580c', 'LIGHT NOVEL', 'FlipPlay Novel'],
        ];

        foreach ($covers as $path => [$c1, $c2, $badge, $label]) {
            if (Storage::disk('public')->exists($path)) {
                continue;
            }

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 360" fill="none">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="600" y2="360" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="{$c1}" />
      <stop offset="100%" stop-color="{$c2}" />
    </linearGradient>
  </defs>
  <rect width="600" height="360" rx="20" fill="url(#bg)" />
  <rect x="44" y="44" width="148" height="34" rx="17" fill="#0b1020" fill-opacity="0.65" />
  <text x="118" y="66" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="13" font-weight="700">{$badge}</text>
  <text x="44" y="275" fill="#ffffff" font-family="sans-serif" font-size="36" font-weight="800">{$label}</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);
        }
    }
}
