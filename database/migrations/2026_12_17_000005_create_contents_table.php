<?php

use App\Enums\SyncStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->foreignId('social_account_id')->nullable()->constrained('social_accounts')->nullOnDelete();
            $table->string('platform', 32)->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('post_url', 1000);
            $table->string('external_id')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('sync_status', 32)->default(SyncStatus::Pending->value)->index();
            $table->text('sync_error')->nullable();
            $table->timestamp('last_synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['platform', 'external_id'], 'contents_platform_external_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
