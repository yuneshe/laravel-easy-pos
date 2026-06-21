<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('created_by')
                ->nullable()
                ->after('customer_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['created_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Drop FK first (Laravel does this automatically in many cases, but explicit is safer)
            $table->dropForeign(['created_by']);
            $table->dropIndex(['created_by', 'created_at']);
            $table->dropColumn('created_by');
        });
    }
};
