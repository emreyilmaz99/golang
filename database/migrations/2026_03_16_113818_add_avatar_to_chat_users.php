<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('token');
            $table->string('status_text')->default('Hey there! I am using GoChat')->after('avatar');
        });
    }

    public function down(): void
    {
        Schema::table('chat_users', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'status_text']);
        });
    }
};
