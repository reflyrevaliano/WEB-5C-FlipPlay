<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::query()->where('email', 'abu@gmail.com')->first();
        $viewer = User::query()->where('email', 'user@flipplay.test')->first();

        $items = [
            // 3 Aura Awal (8 judul)
            [
                'title' => 'Solo Leveling: Arise',
                'type' => 'anime',
                'genre' => 'Action, Fantasy',
                'aura' => 'High Energy',
                'release_year' => 2024,
                'episodes_or_chapters' => 25,
                'rating' => 8.9,
                'synopsis' => 'Sung Jinwoo bangkit dari pemburu terlemah menjadi Shadow Monarch untuk menaklukkan dungeon paling mematikan.',
                'cover_path' => 'covers/solo-leveling-arise.jpg',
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
                'cover_path' => 'covers/moving.jpg',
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
                'cover_path' => 'covers/frieren-beyond-journeys-end.jpg',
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
                'cover_path' => 'covers/86-eighty-six.jpg',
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
                'cover_path' => 'covers/dandadan.jpg',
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
                'cover_path' => 'covers/when-life-gives-you-tangerines.jpg',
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
                'cover_path' => 'covers/sakamoto-days.jpg',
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
                'cover_path' => 'covers/the-apothecary-diaries.jpg',
            ],

            // 10 Aura Baru (masing-masing punya judul & gambar cover unik)
            [
                'title' => 'Laid-Back Camp',
                'type' => 'anime',
                'genre' => 'Slice of Life, Adventure',
                'aura' => 'Cozy Comfort',
                'release_year' => 2018,
                'episodes_or_chapters' => 12,
                'rating' => 8.3,
                'synopsis' => 'Rin dan Nadeshiko menjelajahi perkemahan musim dingin nan tenang dengan pemandangan Gunung Fuji dan minuman hangat.',
                'cover_path' => 'covers/laid-back-camp.jpg',
            ],
            [
                'title' => 'Steins;Gate',
                'type' => 'anime',
                'genre' => 'Sci-Fi, Thriller',
                'aura' => 'Mind-Bending',
                'release_year' => 2011,
                'episodes_or_chapters' => 24,
                'rating' => 9.1,
                'synopsis' => 'Eksperimen mengirim pesan ke masa lalu memicu rentetan paradoks waktu yang mengancam nyawa sahabat-sahabat Okabe.',
                'cover_path' => 'covers/steins-gate.jpg',
            ],
            [
                'title' => 'Hospital Playlist',
                'type' => 'drama',
                'genre' => 'Medical, Slice of Life',
                'aura' => 'Heartwarming',
                'release_year' => 2020,
                'episodes_or_chapters' => 12,
                'rating' => 9.0,
                'synopsis' => 'Lima dokter spesialis yang bersahabat sejak kuliah menjalani suka duka rumah sakit sembari bermain band bersama.',
                'cover_path' => 'covers/hospital-playlist.jpg',
            ],
            [
                'title' => 'Monster',
                'type' => 'manga',
                'genre' => 'Psychological, Mystery, Thriller',
                'aura' => 'Dark Suspense',
                'release_year' => 1994,
                'episodes_or_chapters' => 162,
                'rating' => 9.2,
                'synopsis' => 'Dokter bedah Dr. Tenma mempertaruhkan segalanya untuk menghentikan sosok berbahaya yang dulu pernah ia selamatkan.',
                'cover_path' => 'covers/monster.jpg',
            ],
            [
                'title' => 'Mushoku Tensei',
                'type' => 'light_novel',
                'genre' => 'Fantasy, Adventure',
                'aura' => 'Epic Quest',
                'release_year' => 2014,
                'episodes_or_chapters' => 26,
                'rating' => 8.8,
                'synopsis' => 'Sebuah perjalanan epik melintasi benua sihir yang luas demi memulai hidup baru dengan penuh tekad dan tanggung jawab.',
                'cover_path' => 'covers/mushoku-tensei.jpg',
            ],
            [
                'title' => 'Midnight Diner',
                'type' => 'drama',
                'genre' => 'Drama, Slice of Life, Food',
                'aura' => 'Late Night Chill',
                'release_year' => 2009,
                'episodes_or_chapters' => 10,
                'rating' => 8.6,
                'synopsis' => 'Kedai kecil di sudut Shinjuku yang buka tengah malam menyajikan hidangan hangat beserta kisah hidup tiap pelanggannya.',
                'cover_path' => 'covers/midnight-diner.jpg',
            ],
            [
                'title' => 'Attack on Titan',
                'type' => 'anime',
                'genre' => 'Action, Mystery, Dark Fantasy',
                'aura' => 'Plot Twist',
                'release_year' => 2013,
                'episodes_or_chapters' => 89,
                'rating' => 9.1,
                'synopsis' => 'Perjuangan umat manusia bertahan di balik tembok raksasa perlahan membuka rahasia mengejutkan tentang dunia luar.',
                'cover_path' => 'covers/attack-on-titan.jpg',
            ],
            [
                'title' => 'Reply 1988',
                'type' => 'drama',
                'genre' => 'Comedy, Drama, Family',
                'aura' => 'Nostalgic',
                'release_year' => 2015,
                'episodes_or_chapters' => 20,
                'rating' => 9.3,
                'synopsis' => 'Kisah hangat lima keluarga bertetangga di gang kecil Ssangmun-dong tahun 1988 yang penuh kenangan masa remaja.',
                'cover_path' => 'covers/reply-1988.jpg',
            ],
            [
                'title' => 'Spy x Family',
                'type' => 'manga',
                'genre' => 'Action, Comedy, Slice of Life',
                'aura' => 'Laugh Out Loud',
                'release_year' => 2019,
                'episodes_or_chapters' => 110,
                'rating' => 8.7,
                'synopsis' => 'Seorang mata-mata, pembunuh bayaran, dan anak telepati membentuk keluarga palsu demi misi perdamaian yang kocak.',
                'cover_path' => 'covers/spy-x-family.jpg',
            ],
            [
                'title' => 'Violet Evergarden',
                'type' => 'light_novel',
                'genre' => 'Drama, Fantasy',
                'aura' => 'Healing',
                'release_year' => 2015,
                'episodes_or_chapters' => 4,
                'rating' => 9.0,
                'synopsis' => 'Mantan prajurit muda belajar memahami arti kata cinta melalui surat-surat penuh perasaan sebagai Auto Memory Doll.',
                'cover_path' => 'covers/violet-evergarden.jpg',
            ],
        ];

        $this->ensureCoverAssets($items);

        $seededMedia = [];
        foreach ($items as $item) {
            $item['user_id'] = $creator?->id;
            $seededMedia[] = Media::updateOrCreate(
                ['title' => $item['title']],
                $item
            );
        }

        if ($viewer && count($seededMedia) >= 3) {
            $viewer->collections()->syncWithoutDetaching([
                $seededMedia[0]->id,
                $seededMedia[2]->id,
            ]);
        }
    }

    /**
     * Menyalin aset gambar cover per-judul dari database/seeders/assets/covers ke disk public
     * sehingga seluruh 18 judul memiliki gambar unik yang tetap tersedia offline saat clone ulang.
     *
     * @param  list<array<string, mixed>>  $items
     */
    private function ensureCoverAssets(array $items): void
    {
        $sourceDir = database_path('seeders/assets/covers');

        foreach ($items as $item) {
            $relativePath = (string) ($item['cover_path'] ?? '');
            if ($relativePath === '') {
                continue;
            }

            $filename = basename($relativePath);
            $sourceFile = $sourceDir.DIRECTORY_SEPARATOR.$filename;

            if (File::exists($sourceFile)) {
                Storage::disk('public')->put($relativePath, File::get($sourceFile));
            }
        }
    }
}
