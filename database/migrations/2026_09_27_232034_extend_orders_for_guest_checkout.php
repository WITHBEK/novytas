<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('total', 'total_amount');
            $table->uuid('checkout_token')->nullable()->unique();
            $table->string('guest_token_hash', 64)->nullable();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->unique('invoice_id');
            $table->json('metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['invoice_id']);
            $table->dropColumn('metadata');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('total_amount', 'total');
            $table->dropUnique(['checkout_token']);
            $table->dropColumn(['checkout_token', 'guest_token_hash']);
        });
    }
};
