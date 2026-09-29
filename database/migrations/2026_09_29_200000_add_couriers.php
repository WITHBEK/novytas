<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            // admin: full back office; courier: only the delivery board.
            $table->string('role', 20)->default('admin')->after('password')->index();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('courier_id')->nullable()->after('user_id')->constrained('admins')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable()->after('courier_id');
            $table->timestamp('shipped_at')->nullable()->after('claimed_at');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->index(['courier_id', 'order_status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['courier_id', 'order_status']);
            $table->dropConstrainedForeignId('courier_id');
            $table->dropColumn(['claimed_at', 'shipped_at', 'delivered_at']);
        });
        Schema::table('admins', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
