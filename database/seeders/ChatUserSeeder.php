<?php

namespace Database\Seeders;

use App\Models\ChatUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ChatUserSeeder extends Seeder
{
    public function run(): void
    {
        // WhatsApp'ta telefon no ile giriş yapılır
        // Bizde kullanıcı adı + token ile giriş
        // Token = WhatsApp'taki SMS doğrulama kodu gibi düşün

        ChatUser::updateOrCreate(
            ['username' => 'test1'],
            ['token' => 'token-test1-' . Str::random(32)]
        );

        ChatUser::updateOrCreate(
            ['username' => 'test2'],
            ['token' => 'token-test2-' . Str::random(32)]
        );
    }
}
