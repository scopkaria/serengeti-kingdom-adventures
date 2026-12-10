<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->string('tagline')->nullable()->after('country');
            $table->json('key_facts')->nullable()->after('best_time_to_visit');
            $table->json('faqs')->nullable()->after('highlights');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['tagline', 'key_facts', 'faqs']);
        });
    }
};
