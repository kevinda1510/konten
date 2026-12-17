<?php

use App\Enums\SocialAccountStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('platform', 32)->index();
            $table->string('account_name');
            $table->string('external_account_id')->nullable();
            $table->string('username')->nullable();
            $table->text('avatar_url')->nullable();
            $table->string('status', 32)->default(SocialAccountStatus::Disconnected->value)->index();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'external_account_id'], 'social_accounts_platform_external_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
