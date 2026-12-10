<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    protected array $tables = ['tours', 'destinations', 'accommodations', 'blog_posts', 'pages', 'mountains', 'mountain_routes'];

    /**
     * The search phrase each page should rank for, per language (stored as a translatable
     * JSON column, like meta_title).
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->json('focus_keyphrase')->nullable()->after('meta_description');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('focus_keyphrase');
            });
        }
    }
};
