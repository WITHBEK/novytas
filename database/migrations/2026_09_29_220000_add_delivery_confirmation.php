<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // An admin checks each delivery the courier reported as handed over.
            $table->timestamp('delivery_confirmed_at')->nullable()->after('delivered_at');
            $table->foreignId('delivery_confirmed_by')->nullable()->after('delivery_confirmed_at')->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_confirmed_by');
            $table->dropColumn('delivery_confirmed_at');
        });
    }
};
