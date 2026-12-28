<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Admin/Creator tidak boleh dibuat melalui register publik (Modul 5 RBAC)
        $creator = User::firstOrNew(['email' => 'abu@gmail.com']);
        $creator->name = 'Abu Bakar';
        $creator->password = Hash::make('abubakar');
        $creator->role = 'creator';
        $creator->save();

        // Pindahkan kepemilikan media & bersihkan akun creator lama jika sebelumnya ada
        $legacyCreator = User::query()
            ->where('email', 'creator@flipplay.test')
            ->where('id', '!=', $creator->id)
            ->first();

        if ($legacyCreator) {
            Media::query()->where('user_id', $legacyCreator->id)->update(['user_id' => $creator->id]);
            $legacyCreator->delete();
        }

        // Akun User demo biasa
        $user = User::firstOrNew(['email' => 'user@flipplay.test']);
        $user->name = 'Revaliano Viewer';
        $user->password = Hash::make('password123');
        $user->role = 'user';
        $user->save();
    }
}
