<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The latest SEO and readability analysis of each public page, per language.
     */
    public function up(): void
    {
        Schema::create('seo_reports', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 100);
            $table->string('locale', 5);
            $table->nullableMorphs('subject');
            $table->string('label')->nullable();
            $table->string('page_type', 40)->nullable();
            $table->string('url', 500);
            $table->unsignedSmallInteger('status_code')->default(200);
            $table->text('title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('focus_keyphrase')->nullable();
            $table->unsignedTinyInteger('seo_score')->nullable();
            $table->unsignedTinyInteger('readability_score')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->json('checks')->nullable();
            $table->text('issues')->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();

            $table->unique(['page_key', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_reports');
    }
};
