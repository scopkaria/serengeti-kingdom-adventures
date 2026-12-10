<?php

namespace App\Models;

use App\Models\Concerns\HasStandardMediaConversions;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * An email to every subscriber: an offer written in the admin, or a new blog post. Sent
 * through Brevo when it is connected, otherwise by the site itself.
 */
class EmailCampaign extends Model implements HasMedia
{
    use HasFactory;
    use HasStandardMediaConversions, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    public const STATUSES = ['draft' => 'Draft', 'sending' => 'Sending', 'sent' => 'Sent', 'failed' => 'Failed'];

    protected $fillable = [
        'subject', 'preheader', 'heading', 'body', 'button_text', 'button_url', 'locale', 'blog_post_id',
        'status', 'sent_via', 'recipients_count', 'brevo_campaign_id', 'error', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function blogPost(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class);
    }

    public function imageUrl(): ?string
    {
        $media = $this->getFirstMedia('image');

        return $media ? ($media->hasGeneratedConversion('email') ? $media->getUrl('email') : $media->getUrl()) : null;
    }

    public function isSent(): bool
    {
        return in_array($this->status, ['sending', 'sent'], true);
    }

    /**
     * What the email says in a language. A new blog post is told in the reader's own
     * language (its translation); a campaign written in the admin is sent as written.
     *
     * @return array{subject: string, preheader: ?string, heading: string, body: string, image: ?string, button_text: ?string, button_url: ?string}
     */
    public function contentFor(string $locale): array
    {
        if ($post = $this->blogPost) {
            $previous = app()->getLocale();
            app()->setLocale($locale);

            try {
                $standfirst = $post->standfirst(320);

                return [
                    'subject' => __('New on our blog: :title', ['title' => $post->title]),
                    'preheader' => $standfirst,
                    'heading' => $post->title,
                    'body' => '<p>'.e($standfirst).'</p>',
                    'image' => $this->imageUrl() ?? $post->getFirstMediaUrl('featured_image', 'email') ?: null,
                    'button_text' => __('Read the story'),
                    'button_url' => route('blog.show', ['locale' => $locale, 'blogPost' => $post->slug]),
                ];
            } finally {
                app()->setLocale($previous);
            }
        }

        return [
            'subject' => $this->subject,
            'preheader' => $this->preheader,
            'heading' => $this->heading ?: $this->subject,
            'body' => (string) $this->body,
            'image' => $this->imageUrl(),
            'button_text' => $this->button_text,
            'button_url' => Locales::localizeUrl($this->button_url, $locale),
        ];
    }

    /**
     * The subscribers this campaign goes to.
     *
     * @return Builder<Subscriber>
     */
    public function recipients(): Builder
    {
        return Subscriber::query()->active()->when($this->locale, fn (Builder $query) => $query->where('locale', $this->locale));
    }
}
