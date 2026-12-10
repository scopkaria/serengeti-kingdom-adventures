<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Emails sent to every subscriber: offers written in the admin, and new blog posts.
     */
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->string('preheader')->nullable();
            $table->string('heading');
            $table->longText('body')->nullable();
            $table->string('button_text')->nullable();
            $table->string('button_url')->nullable();
            // Only subscribers who signed up in this language, or everyone when empty.
            $table->string('locale', 5)->nullable();
            $table->foreignId('blog_post_id')->nullable()->constrained()->nullOnDelete();
            // draft, sending, sent, failed
            $table->string('status', 20)->default('draft');
            $table->string('sent_via', 20)->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->string('brevo_campaign_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
