<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Old web addresses of stories, categories, tags, authors, galleries and
 * pages, so links shared before a slug change keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('locale', 10);
            $table->string('old_slug');
            $table->unsignedBigInteger('owner_id');
            $table->timestamps();

            $table->unique(['type', 'locale', 'old_slug']);
            $table->index(['type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
    }
};
