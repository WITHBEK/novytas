<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);

            $table->dropColumn([
                'email',
                'email_verified_at',
                'password',
            ]);

            $table->string('phone', 20)
                ->unique()
                ->after('id');

            $table->timestamp('phone_verified_at')
                ->nullable()
                ->after('phone');

            $table->boolean('is_active')
                ->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);

            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'is_active',
            ]);

            $table->string('email')->unique()->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
        });
    }
};
