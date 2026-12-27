<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Creator tidak boleh dibuat melalui register publik (Modul 5 RBAC)
        $creator = User::firstOrNew(['email' => 'creator@flipplay.test']);
        $creator->name = 'Naira Creator Studio';
        $creator->password = Hash::make('password123');
        $creator->role = 'creator';
        $creator->save();

        // Akun User demo biasa
        $user = User::firstOrNew(['email' => 'user@flipplay.test']);
        $user->name = 'Revaliano Viewer';
        $user->password = Hash::make('password123');
        $user->role = 'user';
        $user->save();
    }
}
