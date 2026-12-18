<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ml_analysis_runs')) {
            Schema::create('ml_analysis_runs', function (Blueprint $table) {
                $table->id();
                $table->string('run_code', 40)->unique();
                $table->string('run_type', 30)->default('analysis')->index(); // analysis | training
                $table->string('algorithm', 60)->default('IsolationForest')->index();
                $table->string('source_type', 60)->index();
                $table->string('origin_scope', 40)->index(); // kaggle_experimental | porco_sensors
                $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('total_records')->default(0);
                $table->unsignedInteger('normal_count')->default(0);
                $table->unsignedInteger('anomaly_count')->default(0);
                $table->unsignedInteger('saved_count')->default(0);
                $table->unsignedInteger('duplicate_count')->default(0);
                $table->double('anomaly_rate')->default(0);
                $table->unsignedInteger('execution_time_ms')->nullable();
                $table->json('parameters')->nullable();
                $table->json('metrics_snapshot')->nullable();
                $table->string('status', 30)->default('COMPLETADO')->index();
                $table->text('notes')->nullable();
                $table->timestamp('executed_at')->useCurrent()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_analysis_runs');
    }
};
