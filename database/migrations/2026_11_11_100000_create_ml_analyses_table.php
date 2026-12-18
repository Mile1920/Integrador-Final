<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ml_analyses', function (Blueprint $table) {
            $table->id();
            $table->string('analysis_uuid', 32)->nullable();
            $table->string('record_hash', 64)->unique();
            $table->string('source_type', 60)->index();
            $table->string('origin_scope', 40)->index(); // kaggle_experimental | porco_sensors
            $table->string('algorithm', 50)->default('IsolationForest');
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->foreignId('sensor_data_id')->nullable()->constrained('sensor_data')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable()->index();
            $table->timestamp('analyzed_at')->useCurrent()->index();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->smallInteger('ml_prediction'); // 1 (normal) | -1 (anomala)
            $table->string('classification', 20)->index();
            $table->double('anomaly_score');
            $table->json('variables_analyzed');
            $table->json('raw_values');
            $table->json('processed_values')->nullable();
            $table->json('contributing_variables')->nullable();
            $table->string('expert_status', 60)->nullable()->index();
            $table->string('attention_level', 30)->default('informativo');
            $table->json('expert_evaluation')->nullable();
            $table->string('status', 50)->default('PENDIENTE_REVISION');
            $table->text('description');
            $table->text('technical_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_analyses');
    }
};
