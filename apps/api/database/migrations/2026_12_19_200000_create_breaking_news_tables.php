<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('breaking_news', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->nullable()->unique()->constrained('articles')->cascadeOnDelete();
            $table->string('severity', 24)->default('breaking');
            $table->string('external_url', 500)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'sort_order', 'starts_at', 'expires_at'], 'breaking_news_live_idx');
        });

        Schema::create('breaking_news_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('breaking_news_id')->constrained('breaking_news')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('headline', 240);
            $table->timestamps();

            $table->unique(['breaking_news_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('breaking_news_translations');
        Schema::dropIfExists('breaking_news');
    }
};
