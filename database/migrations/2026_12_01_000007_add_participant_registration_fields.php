<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp', 32)->nullable()->after('password');
            $table->string('identity_number', 100)->nullable()->after('whatsapp');
            $table->string('origin_name')->nullable()->after('identity_number');
            $table->string('profile_photo_path')->nullable()->after('origin_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp',
                'identity_number',
                'origin_name',
                'profile_photo_path',
            ]);
        });
    }
};
