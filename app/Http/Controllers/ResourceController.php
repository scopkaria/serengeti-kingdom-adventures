<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\Subscriber;
use App\Models\Tour;
use App\Support\Brevo;
use App\Support\ResourceAccess;
use App\Support\SiteImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ResourceController extends Controller
{
    /**
     * The Resources page: every download, open to read (and to search engines) and
     * downloaded once the visitor has subscribed. It is the same for everyone, so the page
     * cache can keep it.
     */
    public function index(): View
    {
        $downloads = Download::query()->available()->with('media')->orderBy('sort_order')->orderBy('id')->get();

        return view('resources.index', [
            'downloads' => $downloads,
            'categories' => array_intersect_key(Download::CATEGORIES, $downloads->pluck('category')->flip()->all()),
            // Its own photo (Site Images), else the About Us photo, else a safari photo.
            'heroImage' => SiteImages::url('resources_hero', 'hero')
                ?: SiteImages::url('about_hero', 'hero')
                ?: Tour::query()->where('is_published', true)->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))->orderBy('id')->first()?->getFirstMediaUrl('featured_image', 'hero')
                ?: null,
        ]);
    }

    /**
     * Subscribes the visitor and opens every download in this browser.
     */
    public function unlock(Request $request): JsonResponse|RedirectResponse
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

        $subscriber = Subscriber::subscribe($email, ['name' => $data['name'], 'locale' => app()->getLocale(), 'source' => 'resources', 'ip_address' => $request->ip()]);

        if ($isNew && Brevo::isConfigured()) {
            defer(fn () => rescue(fn () => app(Brevo::class)->syncContact($subscriber)));
        }

        $name = $subscriber->firstName() ?? $data['name'];
        $message = $isNew
            ? __('Thank you, :name. Every download is now open to you.', ['name' => $name])
            : __('Welcome back, :name. Every download is open to you.', ['name' => $name]);

        $response = $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('resources.index')->with('resources_status', $message);

        return $response->withCookie(ResourceAccess::cookie($subscriber));
    }

    /**
     * The file, or the page where a large video is hosted, for a subscriber. Anyone else is
     * sent to the form on the Resources page, which then continues to this download.
     */
    public function download(Request $request, Download $download): Response
    {
        abort_unless($download->is_published, 404);

        $file = $download->file();

        abort_if(! $file && blank($download->external_url), 404);

        if (! ResourceAccess::subscriber($request)) {
            return redirect()->to(route('resources.index', ['download' => $download->id]).'#unlock');
        }

        $download->increment('download_count');

        // Storage::download gives the file name an ASCII fallback, so names like
        // "Safari-Broschüre" download correctly in every browser.
        return $file
            ? Storage::disk($file->disk)->download($file->getPathRelativeToRoot(), $file->file_name, ['Content-Type' => $file->mime_type])
            : redirect()->away($download->external_url);
    }
}
