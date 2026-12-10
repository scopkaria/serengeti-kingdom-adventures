<?php

namespace App\Console\Commands;

use App\Models\BlogPost;
use App\Support\CampaignSender;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('newsletter:announce-posts')]
#[Description('Email subscribers about blog posts whose publish date has arrived')]
class AnnouncePostsToSubscribers extends Command
{
    public function handle(CampaignSender $sender): int
    {
        $posts = BlogPost::query()
            ->where('is_published', true)
            ->whereNull('subscribers_notified_at')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->get();

        foreach ($posts as $post) {
            $campaign = $sender->announce($post);
            $this->line($campaign ? "Sent: {$post->title}" : "Skipped: {$post->title}");
        }

        return self::SUCCESS;
    }
}
