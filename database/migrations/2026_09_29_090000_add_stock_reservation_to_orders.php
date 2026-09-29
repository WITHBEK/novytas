<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // null = legacy order (stock taken at payment), reserved, committed, released
            $table->string('stock_state', 20)->nullable()->after('payment_status');
            $table->timestamp('reservation_expires_at')->nullable()->after('stock_state');
            // Set when money was verified but the order cannot be fulfilled as-is (manual refund/restock).
            $table->string('attention_reason', 40)->nullable()->after('reservation_expires_at');
            $table->index(['stock_state', 'reservation_expires_at']);
            $table->index('attention_reason');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['stock_state', 'reservation_expires_at']);
            $table->dropIndex(['attention_reason']);
            $table->dropColumn(['stock_state', 'reservation_expires_at', 'attention_reason']);
        });
    }
};
