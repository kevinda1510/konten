<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_metric_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 32)->index();
            $table->string('metric_name', 64);
            $table->string('display_name', 100);
            $table->string('aggregation_type', 32)->default('latest');
            $table->boolean('is_available')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'metric_name'], 'platform_metric_mappings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_metric_mappings');
    }
};
