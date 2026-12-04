<?php

namespace Tests\Feature;

use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonicals_indexability_and_index_metadata(): void
    {
        $this->app->instance('env', 'production');
        $city = DB::table('cities')->insertGetId(['name' => 'Islamabad', 'slug' => 'islamabad']);
        $area = DB::table('areas')->insertGetId(['name' => 'F-8', 'slug' => 'f-8', 'city_id' => $city]);
        School::factory()->count(13)->create(['city_id' => $city, 'area_id' => $area, 'verified_at' => now(), 'listing_status' => 'published']);
        foreach (['/' => '/', '/schools' => '/schools', '/schools/islamabad' => '/schools/islamabad',
            '/schools/islamabad/f-8' => '/schools/islamabad/f-8', '/schools/islamabad?page=2' => '/schools/islamabad?page=2'] as $path => $canonical) {
            $this->get('https://taleemfinder.pk'.$path)->assertOk()
                ->assertSee('<link rel="canonical" href="https://taleemfinder.pk'.$canonical.'">', false)
                ->assertDontSee('content="noindex, follow"', false);
        }
        $this->get('http://localhost/schools')->assertSee('<link rel="canonical" href="https://taleemfinder.pk/schools">', false);
        $this->get('https://taleemfinder.pk/schools/islamabad?page=2')->assertSee('Schools in Islamabad · page 2')
            ->assertSee('13 verified schools in Islamabad. Compare fees, boards, facilities and reviews.');
        foreach (['q=sample', 'city=islamabad', 'area=f-8', 'sort=name', 'view=grid', 'board=sample', 'level=sample', 'has_fees=1'] as $filter) {
            $this->get('https://taleemfinder.pk/schools?page=2&'.$filter)
                ->assertSee('<link rel="canonical" href="https://taleemfinder.pk/schools">', false)
                ->assertSee('<meta name="robots" content="noindex, follow">', false);
        }
        $this->get('https://taleemfinder.pk/saved')->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('https://taleemfinder.pk/schools/islamabad/missing')->assertNotFound();
    }

    public function test_sharing_uses_approved_gallery_then_logo_and_preserves_overrides(): void
    {
        $this->app->instance('env', 'production');
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg==');
        Storage::fake('public')->put('listing-media/synthetic.png', $image);
        Storage::disk('public')->put('logos/synthetic.png', $image);
        $school = School::factory()->create([
            'name' => 'Synthetic Campus', 'tagline' => null, 'description' => '<b>'.str_repeat('A', 170).'</b>',
            'logo_path' => 'logos/synthetic.png', 'verified_at' => now(), 'listing_status' => 'published',
        ]);
        $path = 'https://taleemfinder.pk/institutions/'.$school->slug;
        $photo = DB::table('school_media')->insertGetId([
            'school_id' => $school->id, 'kind' => 'photo', 'path' => 'listing-media/synthetic.png', 'is_approved' => false,
        ]);
        $this->get($path)->assertSee('<link rel="canonical" href="'.$path.'">', false)
            ->assertSee('<meta property="og:url" content="'.$path.'">', false)
            ->assertSee('<meta property="og:title" content="Synthetic Campus · School · TaleemFinder">', false)
            ->assertSee('<meta property="og:description" content="'.str_repeat('A', 160).'">', false)
            ->assertSee('<meta property="og:image" content="'.$path.'/logo">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false);
        DB::table('school_media')->where('id', $photo)->update(['is_approved' => true]);
        $school->forceFill(['seo_title' => 'Custom title', 'seo_description' => 'Custom description'])->save();
        $this->get($path)->assertSee('<meta property="og:image" content="'.$path.'/media/'.$photo.'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:title" content="Custom title · TaleemFinder">', false)
            ->assertSee('<meta name="twitter:description" content="Custom description">', false);
        $this->get('https://taleemfinder.pk/')->assertDontSee('property="og:image"', false)->assertDontSee('name="twitter:image"', false)
            ->assertSee('<meta property="og:site_name" content="TaleemFinder">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:locale" content="en_PK">', false);
    }

    public function test_structured_data_matches_public_content_and_escapes_script_delimiters(): void
    {
        $name = 'Synthetic "</script><script>alert(1)</script>';
        foreach (['school' => 'School', 'college' => 'CollegeOrUniversity', 'university' => 'CollegeOrUniversity',
            'training_institute' => 'EducationalOrganization'] as $kind => $type) {
            $school = School::factory()->create([
                'name' => $name, 'institute_type' => $kind, 'tagline' => 'Synthetic tagline',
                'listing_status' => 'published', 'verified_at' => now(), 'address_line' => null,
                'phone' => null, 'website_url' => null, 'email' => 'private@example.test',
            ]);
            $response = $this->get('/institutions/'.$school->slug)->assertOk()
                ->assertDontSee('</script><script>alert(1)</script>', false)
                ->assertDontSee('aggregateRating', false);
            preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);
            $blocks = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
            $this->assertCount(2, $blocks);
            $this->assertSame($type, $blocks[0]['@type']);
            $this->assertSame($name, $blocks[0]['name']);
            foreach (['email', 'address', 'telephone', 'sameAs'] as $key) {
                $this->assertArrayNotHasKey($key, $blocks[0]);
            }
            $this->assertSame('BreadcrumbList', $blocks[1]['@type']);
            $this->assertSame($name, $blocks[1]['itemListElement'][2]['name']);
        }
        $this->get('/schools')->assertSee('"@type":"BreadcrumbList"', false);
        $this->get('/')->assertSee('"@type":"Organization"', false);
    }

    public function test_sitemap_and_robots_are_host_aware(): void
    {
        $city = DB::table('cities')->insertGetId(['name' => 'Islamabad', 'slug' => 'islamabad']);
        $area = DB::table('areas')->insertGetId(['name' => 'F-8', 'slug' => 'f-8', 'city_id' => $city]);
        DB::table('areas')->insert(['name' => 'Empty', 'slug' => 'empty', 'city_id' => $city]);
        $school = School::factory()->create(['city_id' => $city, 'area_id' => $area, 'verified_at' => now(), 'listing_status' => 'published', 'updated_at' => '2026-11-25']);
        $hidden = School::factory()->create(['city_id' => $city, 'institute_type' => 'college']);
        $host = 'https://taleemfinder.pk';
        $sitemap = $this->get($host.'/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $sitemap->getContent());
        $sitemap
            ->assertSee('<loc>'.$host.'/schools/islamabad/f-8</loc>', false)->assertSee('<loc>'.$host.'/schools/islamabad</loc>', false)
            ->assertSee('<loc>'.$host.'/institutions/'.$school->slug.'</loc><lastmod>2026-11-25</lastmod>', false)
            ->assertSee('/for-schools')->assertSee('/community-privacy')->assertSee('/admissions')
            ->assertDontSee($hidden->slug)->assertDontSee('/colleges/islamabad')->assertDontSee('/islamabad/empty')
            ->assertDontSee('?q=')->assertDontSee('/dashboard')->assertDontSee('/saved')->assertDontSee('/compare');
        $this->get($host.'/robots.txt')->assertOk()->assertContent("User-agent: *\nAllow: /\nSitemap: https://taleemfinder.pk/sitemap.xml\n")
            ->assertHeaderMissing('X-Robots-Tag');
        $this->get('https://admin.taleemfinder.pk/robots.txt')->assertOk()->assertContent("User-agent: *\nDisallow: /\n")
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->withoutVite()->get('https://admin.taleemfinder.pk/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('https://synthetic-school.taleemfinder.pk/robots.txt')->assertOk()->assertContent("User-agent: *\nAllow: /\n");
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }
}
