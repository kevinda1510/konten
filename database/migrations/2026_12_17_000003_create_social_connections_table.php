<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('social_account_id')->unique()->constrained('social_accounts')->cascadeOnDelete();
            $table->longText('access_token');
            $table->longText('refresh_token')->nullable();
            $table->string('token_type', 50)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->json('scopes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_connections');
    }
};
