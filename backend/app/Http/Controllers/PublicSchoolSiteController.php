<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\BranchModules;
use App\Services\SchoolHomepage;
use App\Services\SchoolThemePalette;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicSchoolSiteController extends Controller
{
    public const RESERVED_SUBDOMAINS = ['admin', 'api', 'app', 'mail', 'school', 'www'];

    public function forHostname(Request $request, BranchModules $modules, string $subdomain, string $page = 'home'): View
    {
        abort_unless(in_array($request->getMethod(), ['GET', 'HEAD'], true) && preg_match('/^[a-z0-9_-]+$/D', $page), 404);

        $schoolId = DB::table('school_site_settings')->where('subdomain', $subdomain)->value('school_id');
        $branch = School::publicDirectory()->whereKey($schoolId)->firstOrFail(['id', 'name', 'slug']);

        return $this->renderSite($modules, $branch, $page, $subdomain);
    }

    public function __invoke(BranchModules $modules, string $school, string $page = 'home'): View
    {
        $branch = School::publicDirectory()->where('slug', $school)->firstOrFail(['id', 'name', 'slug']);
        return $this->renderSite($modules, $branch, $page);
    }

    private function renderSite(BranchModules $modules, School $branch, string $page, ?string $subdomain = null): View
    {
        $module = $modules->forBranch($branch->id)->firstWhere('slug', 'website');
        abort_unless($module['enabled'] ?? false, 404);

        $site = DB::table('school_site_settings as settings')
            ->join('site_themes as theme', 'theme.id', '=', 'settings.site_theme_id')
            ->where('settings.school_id', $branch->id)->where('settings.site_enabled', true)
            ->where('theme.is_active', true)
            ->when($subdomain !== null, fn ($query) => $query->where('settings.subdomain', $subdomain))
            ->firstOrFail(['settings.footer_text', 'settings.primary_color', 'settings.secondary_color', 'settings.font_family', 'settings.homepage_sections', 'settings.subdomain', 'theme.slug as theme_slug']);
        $pages = DB::table('school_pages')->where('school_id', $branch->id)->where('is_published', true);
        $current = (clone $pages)->where('slug', $page)->firstOrFail();
        $navigation = (clone $pages)->where('show_in_menu', true)->orderBy('sort_order')->orderBy('id')->get(['title', 'slug']);

        $content = json_decode($current->content ?? 'null', true);
        $blocks = is_array($content) ? ($content['blocks'] ?? $content) : [];

        $homepage = json_decode($site->homepage_sections ?? 'null', true);
        $homepage = is_array($homepage) ? $homepage : [];
        $themePalette = SchoolThemePalette::variables($site->theme_slug, $homepage['color_scheme'] ?? null);
        $customHomepage = SchoolHomepage::enabled($homepage);
        $isIfsHome = $site->theme_slug === 'ifs' && $page === 'home';
        $isIfsReference = $isIfsHome && ! $customHomepage && $branch->slug === 'islamic-foundation-school';
        $isMehria = ! $customHomepage && $site->theme_slug === 'mehria-quality' && $site->subdomain === 'mehria-quality' && $page === 'home';
        $reusable = $page === 'home' && ! $isIfsReference && ! $isMehria
            && in_array($site->theme_slug, ['efa', 'ifs', 'mehria-quality'], true);
        $sections = $reusable
            ? (clone $pages)->whereIn('slug', SchoolHomepage::SECTIONS)
                ->get(['slug', 'title', 'content'])->keyBy('slug')
            : collect();

        $programPages = $reusable && $site->theme_slug === 'mehria-quality'
            ? (clone $pages)->where('slug', 'like', 'program-%')
                ->orderBy('sort_order')->orderBy('id')->get(['slug', 'title', 'content'])
            : collect();

        $selectedPhotos = $reusable ? array_filter([
            $homepage['hero_image_id'] ?? null,
            $homepage['about_image_id'] ?? null,
            ...array_values((array) ($homepage['gallery_image_ids'] ?? [])),
        ], fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))) : [];

        $photos = $reusable || $isMehria || ($site->theme_slug === 'ifs' && $page === 'home')
            ? DB::table('school_media')->where('school_id', $branch->id)->where('kind', 'photo')
                ->where('is_approved', true)->whereNotNull('path')
                ->when($reusable && $customHomepage, fn ($query) => $query->whereIn('id', $selectedPhotos))
                ->orderBy('sort_order')->orderBy('id')
                ->get(['id', 'path', 'caption', 'alt_text'])
                ->filter(fn ($photo) => preg_match('~\Alisting-media/[A-Za-z0-9]+\.(?:jpe?g|png|webp)\z~', $photo->path))
                ->when(! $reusable || ! $customHomepage, fn ($photos) => $photos->take($isMehria ? 17 : 8))->values()
            : collect();

        if ($reusable && ! $customHomepage && $site->theme_slug === 'efa'
            && $site->subdomain === 'efa' && $branch->slug === 'efa-school-system') {
            return view('school-pages.efa-reference', [
                'branch' => $branch, 'page' => $current, 'homepage' => $homepage, 'photos' => $photos, 'themePalette' => $themePalette,
                'siteSubdomain' => $subdomain, 'document' => $content['document'] ?? null,
                'blocks' => is_array($blocks) ? $blocks : [],
            ]);
        }

        if ($isMehria) {
            $reviews = DB::table('reviews')->where('school_id', $branch->id)->where('status', 'approved')
                ->latest()->limit(6)->get(['body']);

            return view('school-pages.mehria-reference', compact('branch', 'photos', 'reviews', 'themePalette') + ['siteSubdomain' => $subdomain]);
        }

        if ($isIfsReference) {
            $testimonials = DB::table('reviews')->where('school_id', $branch->id)->where('status', 'approved')
                ->latest()->limit(6)->get(['body', 'relationship'])
                ->map(fn ($review) => ['text' => $review->body, 'author' => 'School community review', 'role' => ucfirst($review->relationship ?? '')])
                ->all();

            return view('school-pages.ifs-reference', compact('branch', 'photos', 'testimonials', 'themePalette') + ['siteSubdomain' => $subdomain]);
        }

        return view('directory.school-site', [
            'branch' => $branch, 'site' => $site, 'page' => $current, 'siteSubdomain' => $subdomain,
            'reusable' => $reusable, 'homepage' => $homepage, 'navigation' => $navigation, 'photos' => $photos, 'sections' => $sections, 'programPages' => $programPages, 'document' => $content['document'] ?? null, 'blocks' => is_array($blocks) ? $blocks : [],
        ]);
    }
}
