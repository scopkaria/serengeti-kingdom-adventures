<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes content translatable (spatie/laravel-translatable): every translatable field now
 * stores a JSON object of locale => value. Existing content becomes the English ("en")
 * version, untouched otherwise. Short string columns are widened to hold four languages.
 */
return new class extends Migration
{
    /**
     * table => [field => is the stored value itself JSON (an array), required (NOT NULL)].
     *
     * @var array<string, array<string, array{0: bool, 1: bool}>>
     */
    protected array $fields = [
        'tours' => [
            'name' => [false, true], 'overview' => [false, false], 'itinerary' => [true, false],
            'inclusions' => [true, false], 'exclusions' => [true, false],
            'fitness_requirements' => [true, false], 'what_to_bring' => [true, false],
            'meta_title' => [false, false], 'meta_description' => [false, false],
        ],
        'destinations' => [
            'name' => [false, true], 'tagline' => [false, false], 'description' => [false, false],
            'highlights' => [false, false], 'best_time_to_visit' => [false, false],
            'key_facts' => [true, false], 'faqs' => [true, false],
            'meta_title' => [false, false], 'meta_description' => [false, false],
        ],
        'accommodations' => [
            'description' => [false, false], 'amenities' => [true, false],
            'meta_title' => [false, false], 'meta_description' => [false, false],
        ],
        'blog_posts' => [
            'title' => [false, true], 'excerpt' => [false, false], 'body' => [false, false],
            'meta_title' => [false, false], 'meta_description' => [false, false],
        ],
        'pages' => [
            'title' => [false, true], 'body' => [false, false],
            'meta_title' => [false, false], 'meta_description' => [false, false],
        ],
        'team_members' => [
            'role' => [false, false], 'bio' => [false, false],
        ],
        'tour_categories' => [
            'name' => [false, true], 'description' => [false, false],
        ],
    ];

    public function up(): void
    {
        foreach ($this->fields as $table => $fields) {
            Schema::table($table, function (Blueprint $blueprint) use ($fields) {
                foreach ($fields as $field => [$isJson, $required]) {
                    if (! $isJson) {
                        $column = $blueprint->longText($field);
                        $required ? $column->change() : $column->nullable()->change();
                    }
                }
            });

            DB::table($table)->orderBy('id')->chunkById(100, function ($rows) use ($table, $fields) {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($fields as $field => [$isJson]) {
                        $value = $row->{$field};

                        if ($value === null || $value === '' || $this->isTranslated($value, $isJson)) {
                            continue;
                        }

                        $updates[$field] = json_encode(
                            ['en' => $isJson ? json_decode($value, true) : $value],
                            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                        );
                    }

                    if ($updates) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->fields as $table => $fields) {
            DB::table($table)->orderBy('id')->chunkById(100, function ($rows) use ($table, $fields) {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($fields as $field => [$isJson]) {
                        $decoded = json_decode((string) $row->{$field}, true);

                        if (is_array($decoded) && array_key_exists('en', $decoded)) {
                            $updates[$field] = $isJson ? json_encode($decoded['en'], JSON_UNESCAPED_UNICODE) : $decoded['en'];
                        }
                    }

                    if ($updates) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
        }
    }

    /**
     * Already a {"en": …} translation object (so re-running is safe)?
     */
    protected function isTranslated(string $value, bool $isJson): bool
    {
        $decoded = json_decode($value, true);

        if (! is_array($decoded) || ! array_key_exists('en', $decoded)) {
            return false;
        }

        // A JSON field whose own data happens to be keyed "en" is not possible here (lists of
        // days/items), and a plain-text field never decodes to an object with an "en" key.
        return $isJson ? ! array_is_list($decoded) : true;
    }
};
