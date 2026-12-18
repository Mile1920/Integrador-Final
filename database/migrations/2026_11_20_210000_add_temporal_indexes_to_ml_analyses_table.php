<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ml_analyses')) {
            Schema::table('ml_analyses', function (Blueprint $table) {
                $table->index(['analyzed_at', 'origin_scope', 'classification'], 'ml_analyses_temporal_scope_class_idx');
                $table->index(['algorithm', 'status'], 'ml_analyses_algo_status_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ml_analyses')) {
            Schema::table('ml_analyses', function (Blueprint $table) {
                $table->dropIndex('ml_analyses_temporal_scope_class_idx');
                $table->dropIndex('ml_analyses_algo_status_idx');
            });
        }
    }
};
