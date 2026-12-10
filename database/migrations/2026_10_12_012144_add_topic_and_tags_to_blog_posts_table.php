<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A topic (for the journal filter) and tags for each blog post. The existing posts
     * are given the topic that matches what they are about.
     */
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('topic', 40)->nullable()->index();
            $table->json('tags')->nullable();
        });

        $topics = [
            'best-time-to-visit-tanzania-safari-zanzibar-guide-2026' => ['safari-planning', ['Best time to visit', 'Tanzania safari', 'Zanzibar', 'Great Migration', 'Kilimanjaro']],
            'kilimanjaro-africas-majestic-peak' => ['kilimanjaro', ['Kilimanjaro', 'Trekking', 'Uhuru Peak']],
            'podcast-in-search-of-the-jane-goodall-chimpanzees' => ['chimpanzees', ['Gombe', 'Chimpanzees', 'Jane Goodall', 'Lake Tanganyika']],
            'sustainable-tourism-eco-tips-top-destinations-in-tanzania' => ['responsible-travel', ['Sustainable travel', 'Conservation', 'Communities']],
            'the-datoga-tribe-of-tanzania-discovering-the-unique-culture-and-history-of-the-mangati-people' => ['culture', ['Datoga', 'Culture', 'Lake Eyasi']],
            'a-spectacular-journey-across-the-serengeti-with-exceptional-safaries' => ['great-migration', ['Serengeti', 'Great Migration', 'Wildebeest']],
            'chimpanzee-trekking-in-gombe-national-park' => ['chimpanzees', ['Gombe', 'Chimpanzees', 'Trekking']],
            'when-is-the-best-time-to-climb-kilimanjaro' => ['kilimanjaro', ['Kilimanjaro', 'Best time to visit', 'Trekking']],
            'kilimanjaro-trekking-comprehensive-guide-to-routes-preparation-and-success' => ['kilimanjaro', ['Kilimanjaro', 'Routes', 'Preparation', 'Trekking']],
            'discover-gombe-national-park-chimpanzee-trekking-wildlife-and-conservation' => ['chimpanzees', ['Gombe', 'Chimpanzees', 'Conservation']],
            'witness-the-great-migration-in-june-july-book-your-ultimate-safari-now' => ['great-migration', ['Great Migration', 'Serengeti', 'Grumeti River', 'June and July']],
        ];

        foreach ($topics as $slug => [$topic, $tags]) {
            DB::table('blog_posts')->where('slug', $slug)->whereNull('topic')->update(['topic' => $topic, 'tags' => json_encode($tags)]);
        }
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn(['topic', 'tags']);
        });
    }
};
