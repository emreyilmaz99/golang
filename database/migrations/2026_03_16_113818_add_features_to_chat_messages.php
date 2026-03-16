<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->boolean('is_read')->default(false)->after('type');       // Mavi tik
            $table->string('media_url')->nullable()->after('is_read');       // Medya
            $table->string('media_type')->nullable()->after('media_url');    // image, file
            $table->softDeletes();                                           // Mesaj silme
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['is_read', 'media_url', 'media_type']);
            $table->dropSoftDeletes();
        });
    }
};
