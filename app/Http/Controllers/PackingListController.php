<?php

namespace App\Http\Controllers;

use App\Mail\PackingGuide;
use App\Models\Subscriber;
use App\Support\Brevo;
use App\Support\PackingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackingListController extends Controller
{
    /**
     * How long the download link (on the page and in the email) works.
     */
    public const LINK_LIFETIME_DAYS = 7;

    public function show(): View
    {
        return view('packing-list.show');
    }

    /**
     * The free PDF: the visitor leaves their name and email, gets the guide by email and a
     * download link straight away, and joins the newsletter. Each email is recorded once.
     */
    public function requestGuide(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'website' => ['nullable', 'max:0'],
        ], [
            'website.max' => __('Something went wrong. Please try again.'),
        ]);

        $email = mb_strtolower(trim($data['email']));
        $isNew = ! Subscriber::query()->active()->where('email', $email)->exists();

        $subscriber = $isNew
            ? Subscriber::subscribe($email, ['name' => $data['name'], 'locale' => app()->getLocale(), 'source' => 'packing_list', 'ip_address' => $request->ip()])
            : Subscriber::query()->where('email', $email)->firstOrFail();

        $downloadUrl = static::downloadUrl();

        // Someone who has already been sent the PDF gets the download straight away, not a second email.
        $returning = $subscriber->guide_sent_at !== null && $downloadUrl !== null;

        if (! $returning) {
            if ($downloadUrl !== null) {
                $subscriber->forceFill(['guide_sent_at' => now()])->saveQuietly();
            }

            defer(function () use ($subscriber, $downloadUrl): void {
                rescue(fn () => Mail::to($subscriber->email, $subscriber->name)->locale(app()->getLocale())->send(new PackingGuide($subscriber, $downloadUrl)));
            });
        }

        if ($isNew && Brevo::isConfigured()) {
            defer(fn () => rescue(fn () => app(Brevo::class)->syncContact($subscriber)));
        }

        $message = $returning
            ? __('Welcome back, :name. Your guide is ready to download.', ['name' => $subscriber->firstName() ?? $data['name']])
            : __('The guide is on its way to :email. You can also download it now.', ['email' => $subscriber->email]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'download_url' => $downloadUrl, 'returning' => $returning])
            : back()->with('packing_guide_status', $message)->with('packing_guide_url', $downloadUrl);
    }

    public function download(): StreamedResponse
    {
        $path = PackingList::pdfPath();

        abort_if($path === null, 404);

        return Storage::disk('local')->download($path, PackingList::PDF_NAME, ['Content-Type' => 'application/pdf']);
    }

    /**
     * A signed download link that works for a week, or null while no PDF is uploaded.
     */
    public static function downloadUrl(): ?string
    {
        return PackingList::hasPdf()
            ? URL::temporarySignedRoute('packing-list.download', now()->addDays(static::LINK_LIFETIME_DAYS))
            : null;
    }
}
