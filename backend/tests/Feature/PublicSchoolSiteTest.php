<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Database\Seeders\EfaSiteThemeSeeder;
use Database\Seeders\IfsSiteThemeSeeder;
use Database\Seeders\MehriaSiteThemeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicSchoolSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_subdomains_serve_only_their_public_website_pages(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        $other = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        $module = DB::table('modules')->insertGetId(['slug' => 'website', 'name' => 'Website']);
        $theme = DB::table('site_themes')->insertGetId(['name' => 'Example', 'slug' => 'hostname-theme']);
        $settings = DB::table('school_site_settings')->insertGetId([
            'school_id' => $branch->id, 'site_theme_id' => $theme, 'site_enabled' => true, 'subdomain' => 'example-school',
        ]);
        foreach ([
            [$branch->id, 'home', 'Example school home', true],
            [$branch->id, 'about', 'About this school', true],
            [$branch->id, 'draft', 'Private draft', false],
            [$other->id, 'foreign', 'Other school page', true],
        ] as [$id, $slug, $title, $published]) {
            DB::table('school_pages')->insert([
                'school_id' => $id, 'title' => $title, 'slug' => $slug, 'is_published' => $published, 'show_in_menu' => true,
            ]);
        }

        $host = 'https://example-school.taleemfinder.pk';
        $this->get($host.'/')->assertOk()->assertSee('Example school home')
            ->assertSee('href="/about"', false)->assertDontSee('Private draft');
        $this->get($host.'/about')->assertOk()->assertSee('About this school');
        foreach (['/draft', '/foreign', '/institutions/'.$other->slug, '/api/health', '/login'] as $path) {
            $this->get($host.$path)->assertNotFound();
        }
        $this->postJson($host.'/login')->assertNotFound();
        $this->get('https://unknown-school.taleemfinder.pk/')->assertNotFound();
        $this->get('https://taleemfinder.pk/school-sites/'.$branch->slug)->assertOk();
        $this->withoutVite()->get('https://admin.taleemfinder.pk/login')->assertOk();
        DB::table('school_modules')->insert(['school_id' => $branch->id, 'module_id' => $module, 'is_enabled' => false]);
        $this->get($host.'/')->assertNotFound();
        DB::table('school_modules')->where('school_id', $branch->id)->update(['is_enabled' => true]);
        DB::table('school_site_settings')->where('id', $settings)->update(['site_enabled' => false]);
        $this->get($host.'/')->assertNotFound();
    }

    public function test_reusable_homepage_reads_only_published_branch_content_and_approved_photos(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        $other = School::factory()->create();
        $this->seed(MehriaSiteThemeSeeder::class);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $photo = DB::table('school_media')->insertGetId([
            'school_id' => $branch->id, 'kind' => 'photo', 'is_approved' => true, 'path' => 'listing-media/Hero.webp',
            'alt_text' => 'Approved hero photo',
        ]);
        $foreign = DB::table('school_media')->insertGetId([
            'school_id' => $other->id, 'kind' => 'photo', 'is_approved' => true, 'path' => 'listing-media/Foreign.webp',
            'alt_text' => 'Foreign photo',
        ]);
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_theme_id' => DB::table('site_themes')->where('slug', 'mehria-quality')->value('id'),
            'subdomain' => 'reusable-example', 'site_enabled' => true, 'primary_color' => '#14325A',
            'homepage_sections' => json_encode(['use_reusable_layout' => true, 'hero_headline' => 'Our <em>own</em> school',
                'hero_image_id' => $photo, 'gallery_image_ids' => [$foreign], 'hidden_sections' => ['facilities']]),
        ]);
        foreach (['home' => true, 'academics' => true, 'admissions' => false, 'facilities' => true] as $slug => $published) {
            DB::table('school_pages')->insert([
                'school_id' => $branch->id, 'slug' => $slug, 'title' => ucfirst($slug), 'is_published' => $published,
                'show_in_menu' => true, 'content' => json_encode([['type' => 'paragraph', 'text' => 'Branch '.$slug.' content']]),
            ]);
        }

        $this->get('https://reusable-example.taleemfinder.pk/')->assertOk()
            ->assertSee('Our <em>own</em> school')->assertDontSee('<em>own</em>', false)
            ->assertSee('#14325A')->assertSee('Approved hero photo')->assertSee('Branch academics content')
            ->assertDontSee('Foreign photo')->assertDontSee('Branch admissions content')->assertDontSee('Branch facilities content')
            ->assertDontSee('Mehria Quality');
    }

    public function test_efa_stadium_road_homepage_renders_the_full_reference(): void
    {
        $school = School::factory()->create([
            'slug' => 'efa-school-system', 'verified_at' => now(), 'listing_status' => 'published',
        ]);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(EfaSiteThemeSeeder::class);
        DB::table('school_site_settings')->insert([
            'school_id' => $school->id, 'site_theme_id' => DB::table('site_themes')->where('slug', 'efa')->value('id'),
            'site_enabled' => true, 'subdomain' => 'efa',
        ]);
        DB::table('school_pages')->insert([
            'school_id' => $school->id, 'slug' => 'home', 'title' => 'A campus headline', 'is_published' => true,
        ]);

        $response = $this->get('https://efa.taleemfinder.pk/')->assertOk()
            ->assertSee('efa-reference.css')->assertSee('A campus headline')
            ->assertSee('id="admission-form"', false)->assertSee('id="campus-life"', false)
            ->assertSee('id="gallery"', false)->assertSee('id="news"', false)
            ->assertDontSee('[EDIT:')->assertDontSee('cdn.tailwindcss.com');

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, (int) $xpath->evaluate(
            'count(//*[@id="about"]/div/div/div[1][.//img]/following-sibling::div[1][.//h2])'
        ));
    }

    public function test_efa_about_copy_can_be_overridden_with_plain_text(): void
    {
        $school = School::factory()->create([
            'slug' => 'efa-school-system', 'verified_at' => now(), 'listing_status' => 'published',
        ]);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(EfaSiteThemeSeeder::class);
        DB::table('school_site_settings')->insert([
            'school_id' => $school->id,
            'site_theme_id' => DB::table('site_themes')->where('slug', 'efa')->value('id'),
            'site_enabled' => true, 'subdomain' => 'efa',
            'homepage_sections' => json_encode([
                'about_heading' => 'About our branch',
                'about_intro' => 'Our branch introduction',
                'vision' => 'Our vision for <em>all learners</em>',
            ]),
        ]);
        DB::table('school_pages')->insert([
            'school_id' => $school->id, 'slug' => 'home', 'title' => 'Home', 'is_published' => true,
        ]);

        $this->get('https://efa.taleemfinder.pk/')->assertOk()
            ->assertSee('About our branch')->assertSee('Our branch introduction')
            ->assertSee('Our vision for <em>all learners</em>')
            ->assertDontSee('<em>all learners</em>', false)
            ->assertDontSee('To empower young learners in Rawalpindi')
            ->assertSee('To deliver disciplined, concept-driven education');

        DB::table('school_site_settings')->where('school_id', $school->id)->update([
            'homepage_sections' => json_encode(['mission' => 'Our updated mission']),
        ]);

        $this->get('https://efa.taleemfinder.pk/')->assertOk()
            ->assertSee('Our updated mission')->assertSee('To empower young learners in Rawalpindi')
            ->assertDontSee('To deliver disciplined, concept-driven education');
    }

    public function test_school_settings_reject_invalid_homepage_editor_values(): void
    {
        $branch = School::factory()->create();
        $this->seed(EfaSiteThemeSeeder::class);
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]), 'sanctum');
        $settings = '/api/admin/services/school-site-settings';
        $payload = [
            'school_id' => $branch->id,
            'site_theme_id' => DB::table('site_themes')->where('slug', 'efa')->value('id'),
            'site_enabled' => false,
        ];

        $this->postJson($settings, $payload + [
            'homepage_sections' => json_encode(['color_scheme' => 'unknown', 'vision' => ['invalid']]),
        ])->assertUnprocessable()->assertJsonValidationErrors(['homepage_sections.color_scheme', 'homepage_sections.vision']);

        $homepage = ['color_scheme' => 'navy-red', 'vision' => 'A branch vision', 'future_setting' => ['keep' => true]];
        $id = $this->postJson($settings, $payload + [
            'homepage_sections' => json_encode($homepage),
        ])->assertCreated()->json('data.id');
        $savedHomepage = json_decode(DB::table('school_site_settings')->where('id', $id)->value('homepage_sections'), true);
        ksort($homepage);
        ksort($savedHomepage);
        $this->assertSame($homepage, $savedHomepage);
    }

    public function test_reference_layouts_apply_only_the_selecting_branch_palette(): void
    {
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed([EfaSiteThemeSeeder::class, IfsSiteThemeSeeder::class, MehriaSiteThemeSeeder::class]);

        foreach ([
            ['efa', 'efa-school-system', 'efa', '--color-navy'],
            ['ifs', 'islamic-foundation-school', 'ifs', '--color-primary'],
            ['mehria-quality', 'mehria-quality-school', 'mehria-quality', '--color-royal-700'],
        ] as [$theme, $slug, $host, $variable]) {
            $branch = School::factory()->create([
                'slug' => $slug, 'verified_at' => now(), 'listing_status' => 'published',
            ]);
            $settings = DB::table('school_site_settings')->insertGetId([
                'school_id' => $branch->id,
                'site_theme_id' => DB::table('site_themes')->where('slug', $theme)->value('id'),
                'subdomain' => $host, 'site_enabled' => true,
            ]);
            DB::table('school_pages')->insert([
                'school_id' => $branch->id, 'slug' => 'home', 'title' => 'School home', 'is_published' => true,
            ]);

            $url = 'https://'.$host.'.taleemfinder.pk/';
            $this->get($url)->assertOk()->assertDontSee('id="school-theme-palette"', false);
            DB::table('school_site_settings')->where('id', $settings)->update([
                'homepage_sections' => json_encode(['color_scheme' => 'navy-red']),
            ]);
            $this->get($url)->assertOk()->assertSee($variable.': #0B1F3A', false);
        }
    }

    public function test_branch_can_switch_all_three_themes_with_its_own_content_and_colors(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed([EfaSiteThemeSeeder::class, IfsSiteThemeSeeder::class, MehriaSiteThemeSeeder::class]);

        foreach (['home' => 'Synthetic hero', 'about' => 'Synthetic about', 'steam' => 'Synthetic STEAM program'] as $slug => $title) {
            DB::table('school_pages')->insert([
                'school_id' => $branch->id, 'title' => $title, 'slug' => $slug, 'is_published' => true,
            ]);
        }

        foreach (['Campus', 'Students', 'Classroom'] as $photo) {
            DB::table('school_media')->insert([
                'school_id' => $branch->id, 'kind' => 'photo', 'path' => 'listing-media/'.$photo.'.webp',
                'alt_text' => 'Synthetic '.$photo, 'is_approved' => true,
            ]);
        }

        foreach (['efa' => 'efa-school-home', 'ifs' => 'ifs-branch-home', 'mehria-quality' => 'mehria-school-home'] as $theme => $style) {
            DB::table('school_site_settings')->updateOrInsert(['school_id' => $branch->id], [
                'site_theme_id' => DB::table('site_themes')->where('slug', $theme)->value('id'),
                'subdomain' => 'theme-switch', 'site_enabled' => true,
                'homepage_sections' => json_encode(['color_scheme' => 'green-amber', 'mission' => 'Synthetic mission']),
            ]);

            $this->get('https://theme-switch.taleemfinder.pk/')->assertOk()
                ->assertSee($style)->assertSee('Synthetic hero')->assertSee('Synthetic about')
                ->assertSee('Synthetic mission')->assertSee('Synthetic Campus')
                ->assertSee('--school-brand: #174638', false)
                ->assertDontSee('Stadium Road')->assertDontSee('Bilal Masjid');
        }

        $this->get('https://theme-switch.taleemfinder.pk/')->assertOk()
            ->assertSee('school-home-collage')->assertSee('Synthetic Classroom')
            ->assertSee('Synthetic STEAM program')
            ->assertSee('id="branch-photo-gallery"', false)
            ->assertSee('id="branch-gallery-dialog"', false);
    }

    public function test_reusable_mehria_renders_only_published_branch_program_tabs(): void
    {
        $school = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        $other = School::factory()->create();
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(MehriaSiteThemeSeeder::class);
        DB::table('school_site_settings')->insert([
            'school_id' => $school->id, 'site_enabled' => true, 'subdomain' => 'program-example',
            'site_theme_id' => DB::table('site_themes')->where('slug', 'mehria-quality')->value('id'),
        ]);
        foreach ([
            [$school->id, 'home', 'Home', true, 0],
            [$school->id, 'program-secondary', 'Secondary program', true, 2],
            [$school->id, 'program-primary', 'Primary program', true, 1],
            [$school->id, 'program-draft', 'Draft program', false, 0],
            [$other->id, 'program-foreign', 'Foreign program', true, 0],
        ] as [$id, $slug, $title, $published, $order]) {
            DB::table('school_pages')->insert([
                'school_id' => $id, 'slug' => $slug, 'title' => $title, 'is_published' => $published,
                'sort_order' => $order,
                'content' => json_encode([['type' => 'paragraph', 'text' => $title.' description']]),
            ]);
        }
        $url = 'https://program-example.taleemfinder.pk/';
        $this->get($url)->assertOk()->assertSee('href="#academics"', false)
            ->assertSee('role="tablist"', false)->assertSee('aria-controls="panel-program-primary"', false)
            ->assertSeeInOrder(['Primary program', 'Secondary program'])
            ->assertSee('Primary program description')->assertSee('href="/program-primary"', false)
            ->assertDontSee('Draft program')->assertDontSee('Foreign program');
        $this->get($url.'program-primary')->assertOk()->assertSee('Primary program description');
        $this->get($url.'program-draft')->assertNotFound();
    }

    public function test_mehria_branch_hero_adapts_to_the_available_photos(): void
    {
        $branch = School::factory()->create([
            'name' => 'Synthetic Campus', 'verified_at' => now(), 'listing_status' => 'published',
        ]);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(MehriaSiteThemeSeeder::class);
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_enabled' => true, 'subdomain' => 'collage-example',
            'site_theme_id' => DB::table('site_themes')->where('slug', 'mehria-quality')->value('id'),
        ]);
        DB::table('school_pages')->insert([
            'school_id' => $branch->id, 'slug' => 'home', 'title' => 'Home', 'is_published' => true,
        ]);

        $url = 'https://collage-example.taleemfinder.pk/';
        $this->get($url)->assertOk()
            ->assertSee('/school-themes/mehria-reference.css')
            ->assertSee('/school-themes/mehria-reference.js')
            ->assertSee('id="theme-toggle"', false)
            ->assertSee('id="mobile-menu-btn"', false)
            ->assertSee('class="mehria-hero-panel"', false)
            ->assertSee('mehria-photo-placeholder')
            ->assertDontSee('STEAM Lab Exploration')
            ->assertDontSee('class="school-home-hero-media school-home-placeholder"', false);

        for ($count = 1; $count <= 3; $count++) {
            DB::table('school_media')->insert([
                'school_id' => $branch->id, 'kind' => 'photo', 'is_approved' => true,
                'path' => 'listing-media/Campus'.$count.'.webp',
            ]);
            $this->get($url)->assertOk()
                ->assertSee('data-photo-count="'.$count.'"', false)
                ->assertDontSee('class="mehria-hero-panel"', false);
        }
    }

    public function test_efa_theme_renders_the_selecting_branch_home_and_news(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(EfaSiteThemeSeeder::class);
        $theme = DB::table('site_themes')->where('slug', 'efa')->value('id');
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_theme_id' => $theme, 'site_enabled' => true, 'subdomain' => 'efa-example',
        ]);

        foreach (['home' => 'A branch headline', 'news' => 'Campus updates'] as $slug => $title) {
            DB::table('school_pages')->insert([
                'school_id' => $branch->id, 'title' => $title, 'slug' => $slug, 'is_published' => true,
            ]);
        }

        $this->get('https://efa-example.taleemfinder.pk/')->assertOk()
            ->assertSee('efa-school-home', false)->assertSee('A branch headline')
            ->assertSee('href="#news"', false)->assertSee('Campus updates')
            ->assertDontSee('Stadium Road');
    }

    public function test_mehria_hostname_serves_the_reference_for_the_enabled_branch(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(MehriaSiteThemeSeeder::class);
        $theme = DB::table('site_themes')->where('slug', 'mehria-quality')->value('id');
        $settings = DB::table('school_site_settings')->insertGetId([
            'school_id' => $branch->id, 'site_theme_id' => $theme, 'subdomain' => 'mehria-quality', 'site_enabled' => true,
        ]);
        DB::table('school_pages')->insert([
            'school_id' => $branch->id, 'slug' => 'home', 'title' => 'Home', 'is_published' => true,
        ]);

        $url = 'https://mehria-quality.taleemfinder.pk/';
        $this->get($url)->assertOk()->assertSee('mehria-reference.css')
            ->assertSee('id="whatsapp-form"', false)->assertSee('id="steam"', false)
            ->assertSee('https://www.facebook.com/mehria.quality.3')
            ->assertSee('https://www.instagram.com/mehria_quality/')
            ->assertDontSee('[EDIT:')->assertDontSee('placehold.co');
        DB::table('school_site_settings')->where('id', $settings)->update(['site_enabled' => false]);
        $this->get($url)->assertNotFound();
    }

    public function test_bhara_kahu_homepage_uses_the_full_reference_template(): void
    {
        $branch = School::factory()->create([
            'slug' => 'islamic-foundation-school', 'verified_at' => now(), 'listing_status' => 'published',
        ]);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(IfsSiteThemeSeeder::class);
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_theme_id' => DB::table('site_themes')->where('slug', 'ifs')->value('id'),
            'site_enabled' => true, 'subdomain' => 'ifs',
        ]);
        DB::table('school_pages')->insert([
            'school_id' => $branch->id, 'slug' => 'home', 'title' => 'Home', 'is_published' => true,
        ]);

        $this->get('https://ifs.taleemfinder.pk/')->assertOk()
            ->assertSee('id="mobile-menu-btn"', false)
            ->assertSee('id="contact-form"', false)
            ->assertSee('id="gallery"', false)
            ->assertSee('Simple 4-Step Admission Process')
            ->assertSee('ifs-reference.css')
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertDontSee('Muhammad Tariq');
        $this->get('https://ifs.taleemfinder.pk/draft')->assertNotFound();
    }

    public function test_ifs_theme_uses_published_pages_on_both_public_entry_points(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $this->seed(IfsSiteThemeSeeder::class);
        $theme = DB::table('site_themes')->where('slug', 'ifs')->sole();
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_theme_id' => $theme->id, 'site_enabled' => true, 'subdomain' => 'synthetic-ifs',
            'homepage_sections' => json_encode(['statistics' => [['label' => 'Synthetic statistic', 'value' => '<b>15</b>']]]),
        ]);

        foreach (['home' => true, 'admissions' => true, 'gallery' => false] as $slug => $published) {
            DB::table('school_pages')->insert([
                'school_id' => $branch->id, 'title' => ucfirst($slug), 'slug' => $slug,
                'show_in_menu' => true, 'is_published' => $published,
                'content' => json_encode([['type' => 'paragraph', 'text' => 'Branch-owned '.$slug.' copy']]),
            ]);
        }

        foreach (['ApprovedCampus' => true, 'ApprovedClassroom' => true, 'PrivateCampus' => false] as $name => $approved) {
            DB::table('school_media')->insert([
                'school_id' => $branch->id, 'kind' => 'photo', 'path' => 'listing-media/'.$name.'.webp',
                'alt_text' => $name, 'is_approved' => $approved,
            ]);
        }

        $host = 'https://synthetic-ifs.taleemfinder.pk';
        $this->get($host.'/')->assertOk()
            ->assertSee('ifs-reference.css')->assertSee('islamic-pattern')
            ->assertSee($branch->name)->assertDontSee('Nurturing minds with modern knowledge and Islamic values')
            ->assertSee('Branch-owned home copy')->assertSee('Branch-owned admissions copy')->assertDontSee('Branch-owned gallery copy')
            ->assertSee('href="/admissions"', false)
            ->assertSee('href="#admissions"', false)->assertSee('id="admissions"', false)
            ->assertSee('Synthetic statistic')->assertSee('<b>15</b>')->assertDontSee('<b>15</b>', false)
            ->assertDontSee('href="/gallery"', false)
            ->assertSee('ApprovedCampus')->assertSee('ApprovedClassroom')->assertDontSee('PrivateCampus');
        $this->get($host.'/admissions')->assertOk()
            ->assertSee('class="ifs-inner"', false)
            ->assertDontSee('class="ifs-hero"', false);
        $this->get('https://taleemfinder.pk/school-sites/'.$branch->slug)->assertOk()
            ->assertSee('/school-sites/'.$branch->slug.'/admissions');

        $otherTheme = DB::table('site_themes')->insertGetId(['name' => 'Default', 'slug' => 'synthetic-default']);
        DB::table('school_site_settings')->where('school_id', $branch->id)->update(['site_theme_id' => $otherTheme]);
        $this->get($host.'/')->assertOk()->assertDontSee('class="ifs-hero"', false);
    }

    public function test_rich_school_page_content_renders_theme_and_rejects_unsafe_links(): void
    {
        $branch = School::factory()->create(['verified_at' => now(), 'listing_status' => 'published']);
        DB::table('modules')->insert(['slug' => 'website', 'name' => 'Website']);
        $theme = DB::table('site_themes')->insertGetId(['name' => 'Example', 'slug' => 'example']);
        DB::table('school_site_settings')->insert([
            'school_id' => $branch->id, 'site_theme_id' => $theme, 'site_enabled' => true, 'primary_color' => '#135724',
        ]);
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]), 'sanctum');
        $url = '/api/admin/services/school-pages';
        $text = fn (string $text, array $marks = []) => ['type' => 'text', 'text' => $text, 'marks' => $marks];
        $document = ['type' => 'doc', 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$text('Admissions')]],
            ['type' => 'paragraph', 'content' => [
                $text('<strong>literal</strong>', [['type' => 'bold']]),
                $text('Apply now', [['type' => 'link', 'attrs' => ['href' => 'https://example.test/apply']]]),
            ]],
            ['type' => 'orderedList', 'attrs' => ['start' => 3], 'content' => [
                ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [$text('First step')]]]],
            ]],
        ]];
        $payload = ['school_id' => $branch->id, 'title' => 'Draft home', 'slug' => 'home', 'page_type' => 'home',
            'content' => json_encode(['document' => $document, 'blocks' => [['type' => 'legacy', 'keep' => true]]])];
        $preview = $this->postJson($url.'/preview', $payload)->assertOk()->json('data.html');
        $this->assertStringContainsString('#135724', $preview);
        $this->assertStringContainsString('<strong>&lt;strong&gt;literal&lt;/strong&gt;</strong>', $preview);
        $this->get('/school-sites/'.$branch->slug)->assertNotFound();
        $record = $this->postJson($url, $payload + ['is_published' => true])->assertCreated()->json('data.id');
        $this->get('/school-sites/'.$branch->slug)->assertOk()
            ->assertSee('<h2>Admissions</h2>', false)
            ->assertSee('<ol start="3">', false)
            ->assertSee('href="https://example.test/apply"', false);
        $document['content'][1]['content'][1]['marks'][0]['attrs']['href'] = 'javascript:alert(1)';
        $unsafe = ['content' => json_encode(['document' => $document])];
        $this->patchJson($url.'/'.$record, $unsafe)->assertJsonValidationErrors('content');
        $this->postJson($url.'/preview', $unsafe + $payload)->assertJsonValidationErrors('content');
    }

    public function test_enabled_branch_serves_only_its_published_pages_and_safe_content(): void
    {
        $branch = School::factory()->create(['status' => 'active', 'verified_at' => now(), 'listing_status' => 'published']);
        $other = School::factory()->create(['status' => 'active', 'verified_at' => now(), 'listing_status' => 'published']);
        $module = DB::table('modules')->insertGetId(['slug' => 'website', 'name' => 'Website', 'module_group' => 'services']);
        $theme = DB::table('site_themes')->insertGetId(['name' => 'Synthetic theme', 'slug' => 'synthetic-theme']);
        $blocks = [
            ['type' => 'heading', 'text' => 'Welcome to our school'],
            ['type' => 'paragraph', 'text' => '<script>unsafe</script>'],
            ['type' => 'link', 'text' => 'Approved link', 'url' => 'https://example.test/admissions'],
            ['type' => 'link', 'text' => 'Unsafe link', 'url' => 'javascript:unsafe()'],
        ];
        DB::table('school_pages')->insert([
            ['school_id' => $branch->id, 'title' => 'School home', 'slug' => 'home',
                'is_published' => true, 'show_in_menu' => false, 'sort_order' => 0, 'content' => json_encode(['blocks' => $blocks])],
            ['school_id' => $branch->id, 'title' => 'Second menu page', 'slug' => 'second',
                'is_published' => true, 'show_in_menu' => true, 'sort_order' => 20, 'content' => null],
            ['school_id' => $branch->id, 'title' => 'First menu page', 'slug' => 'first',
                'is_published' => true, 'show_in_menu' => true, 'sort_order' => 10, 'content' => null],
            ['school_id' => $branch->id, 'title' => 'Private draft', 'slug' => 'draft',
                'is_published' => false, 'show_in_menu' => true, 'sort_order' => 0, 'content' => null],
            ['school_id' => $other->id, 'title' => 'Foreign home', 'slug' => 'home',
                'is_published' => true, 'show_in_menu' => true, 'sort_order' => 0, 'content' => null],
            ['school_id' => $other->id, 'title' => 'Foreign page', 'slug' => 'foreign',
                'is_published' => true, 'show_in_menu' => true, 'sort_order' => 0, 'content' => null],
        ]);
        $url = "/school-sites/{$branch->slug}";
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]), 'sanctum');
        $settings = '/api/admin/services/school-site-settings';
        $data = ['school_id' => $branch->id, 'site_theme_id' => $theme, 'site_enabled' => true];
        DB::table('school_modules')->insert(['school_id' => $branch->id, 'module_id' => $module, 'is_enabled' => true]);
        $site = $this->postJson($settings, $data)->assertCreated()->json('data.id');
        $this->app['auth']->forgetGuards();
        $this->get($url)->assertOk()
            ->assertSee('Welcome to our school')
            ->assertSee('&lt;script&gt;unsafe&lt;/script&gt;', false)
            ->assertDontSee('<script>unsafe</script>', false)
            ->assertSee('https://example.test/admissions', false)
            ->assertDontSee('javascript:unsafe()', false)
            ->assertSeeInOrder(['First menu page', 'Second menu page'])
            ->assertDontSee('Private draft')->assertDontSee('Foreign home')->assertDontSee('Foreign page');
        $this->get("$url/first")->assertOk();
        $this->get("$url/draft")->assertNotFound();
        $this->get("$url/foreign")->assertNotFound();
        $this->get('/school-sites/missing-school')->assertNotFound();
        $branch->forceFill(['verified_at' => null])->save();
        $this->get($url)->assertNotFound();
        $branch->forceFill(['verified_at' => now(), 'listing_status' => 'draft'])->save();
        $this->get($url)->assertNotFound();
        $branch->forceFill(['listing_status' => 'published'])->save();
        DB::table('school_pages')->where('school_id', $branch->id)->where('slug', 'home')->update(['is_published' => false]);
        $this->get($url)->assertNotFound();
        $this->get("$url/first")->assertOk();
        DB::table('school_pages')->where('school_id', $branch->id)->where('slug', 'home')->update(['is_published' => true]);

        DB::table('site_themes')->where('id', $theme)->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
        DB::table('site_themes')->where('id', $theme)->update(['is_active' => true]);
        DB::table('school_modules')->where('school_id', $branch->id)->where('module_id', $module)->update(['is_enabled' => false]);
        $this->get($url)->assertNotFound();
        DB::table('school_modules')->where('school_id', $branch->id)->where('module_id', $module)->update(['is_enabled' => true]);
        DB::table('school_site_settings')->where('id', $site)->update(['site_enabled' => false]);
        $this->get($url)->assertNotFound();
        $this->withoutVite()->get("/institutions/{$branch->slug}")->assertOk();
    }
}
