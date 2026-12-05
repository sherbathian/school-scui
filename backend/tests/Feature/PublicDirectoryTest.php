<?php

namespace Tests\Feature;

use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_defaults_to_grid_and_respects_explicit_list_view(): void
    {
        $this->get('/schools')->assertOk()->assertSee('class="results card-grid"', false);
        $this->get('/schools?view=list')->assertOk()->assertSee('class="results"', false)
            ->assertDontSee('class="results card-grid"', false);
    }

    public function test_institution_categories_share_card_controls_and_published_fees(): void
    {
        foreach (['schools' => 'school', 'colleges' => 'college', 'universities' => 'university', 'institutes' => 'training_institute'] as $path => $type) {
            $school = School::factory()->create(['name' => 'Example Campus', 'institute_type' => $type,
                'verified_at' => now(), 'listing_status' => 'published']);
            DB::table('school_listing_fees')->insert(['school_id' => $school->id, 'monthly_fee' => 1234, 'currency' => 'PKR']);
            $this->get('/'.$path.'?view=grid')->assertOk()
                ->assertSee('class="button outline institution-save"', false)
                ->assertSee('aria-label="Save Example Campus"', false)
                ->assertSee('class="button outline institution-compare"', false)
                ->assertSee('PKR 1,234.00');
        }
    }

    public function test_home_keeps_the_institution_action_in_the_main_header(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('class="home-utility"', false)
            ->assertDontSee('For institutions ↗')
            ->assertSee('Add Your School')
            ->assertSee('Featured campus profiles');
    }

    public function test_public_pages_reference_a_nonempty_favicon(): void
    {
        foreach (['/', '/schools', '/admissions', '/login', '/signup'] as $page) {
            $this->get($page)->assertOk()->assertSee('<link rel="icon" type="image/x-icon" href="/favicon.ico?v=', false);
        }

        $icon = file_get_contents(public_path('favicon.ico'));
        $this->assertStringStartsWith("\x00\x00\x01\x00", $icon);
        $this->assertGreaterThan(22, strlen($icon));
    }

    public function test_header_dropdowns_share_an_exclusive_disclosure_group(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertSame(3, substr_count($response->getContent(), '<details class="public-nav-menu" name="directory-navigation">'));
    }

    public function test_comparison_shows_current_published_fees_and_can_hide_matching_rows(): void
    {
        $attributes = ['listing_status' => 'published', 'verified_at' => now(), 'phone' => '555-0100'];
        $first = School::factory()->create($attributes);
        $second = School::factory()->create($attributes);
        DB::table('school_listing_fees')->insert([
            ['school_id' => $first->id, 'monthly_fee' => 1250, 'currency' => 'PKR', 'effective_from' => today()],
            ['school_id' => $first->id, 'monthly_fee' => 9999, 'currency' => 'PKR', 'effective_from' => today()->addDay()],
        ]);

        $this->withSession(['directory.compare' => [$second->slug, $first->slug]])
            ->get('/compare')->assertOk()->assertSeeInOrder([$second->name, $first->name])
            ->assertSee('PKR 1,250')->assertSee('Not published')->assertSee('555-0100')->assertDontSee('PKR 9,999');

        $this->get('/compare?differences=1')->assertOk()->assertSee('PKR 1,250')->assertDontSee('555-0100');
    }

    public function test_only_active_verified_published_listings_are_discoverable(): void
    {
        $visible = School::factory()->create(['name' => 'Visible Campus', 'listing_status' => 'published', 'verified_at' => now()]);
        $hidden = [
            School::factory()->create(['listing_status' => 'published']),
            School::factory()->create(['listing_status' => 'suspended', 'verified_at' => now()]),
            School::factory()->create(['listing_status' => 'published', 'verified_at' => now(), 'status' => 'suspended']),
        ];

        $this->get('/')->assertOk()->assertSee($visible->name);
        $this->get('/schools')->assertOk()->assertSee($visible->name);
        $this->get('/institutions/'.$visible->slug)->assertOk()->assertSee($visible->name);
        $this->get('/sitemap.xml')->assertOk()->assertSee($visible->slug);

        foreach ($hidden as $school) {
            $this->get('/schools')->assertDontSee($school->name);
            $this->get('/institutions/'.$school->slug)->assertNotFound();
            $this->get('/sitemap.xml')->assertDontSee($school->slug);
        }

        $this->post('/saved/'.$visible->slug)->assertRedirect();
        $this->post('/compare/'.$visible->slug)->assertRedirect();
        $this->get('/saved')->assertSee($visible->name);
        $this->get('/compare')->assertSee($visible->name);

        $visible->forceFill(['listing_status' => 'suspended'])->save();
        $this->get('/saved')->assertDontSee($visible->name);
        $this->get('/compare')->assertDontSee($visible->name);
    }

    public function test_public_cards_display_an_existing_logo_only_for_visible_listings(): void
    {
        Storage::fake('public')->put('logos/campus.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg=='));
        $school = School::factory()->create([
            'logo_path' => 'logos/campus.png', 'listing_status' => 'published', 'verified_at' => now(),
        ]);
        $missing = School::factory()->create([
            'name' => "D'Angelo School", 'logo_path' => 'logos/missing.png', 'listing_status' => 'published', 'verified_at' => now(),
        ]);

        $url = route('directory.logo', $school->slug);
        $this->get('/')->assertOk()->assertSee($url)->assertDontSee(route('directory.logo', $missing->slug));
        $this->get('/schools')->assertOk()->assertSee($url);
        $this->get('/institutions/'.$school->slug)->assertOk()
            ->assertSee('class="profile-monogram"><img src="'.$url.'"', false);
        $this->get('/institutions/'.$missing->slug)->assertOk()
            ->assertDontSee(route('directory.logo', $missing->slug))
            ->assertSee('class="profile-monogram"><span aria-hidden="true">D&#039;</span>', false);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $school->forceFill(['listing_status' => 'suspended'])->save();
        $this->get($url)->assertNotFound();
    }

    public function test_directory_filters_by_city_area_keyword_and_type(): void
    {
        $city = DB::table('cities')->insertGetId(['name' => 'Islamabad', 'slug' => 'islamabad']);
        $area = DB::table('areas')->insertGetId(['name' => 'F-8', 'slug' => 'f-8', 'city_id' => $city]);
        $details = ['listing_status' => 'published', 'verified_at' => now(), 'city_id' => $city, 'area_id' => $area];
        School::factory()->create([...$details, 'name' => 'North School']);
        School::factory()->create([...$details, 'name' => 'North College', 'institute_type' => 'college']);
        School::factory()->create([...$details, 'name' => 'South School', 'area_id' => null]);

        $this->get('/schools?city=islamabad&area=f-8&q=North')->assertOk()
            ->assertSee('North School')->assertDontSee('North College')->assertDontSee('South School');
        $this->get('/directory?q=F-8')->assertSee('North College')->assertDontSee('South School');
        $this->get('/schools/islamabad/f-8?view=grid')->assertOk()->assertSee('Schools in F-8, Islamabad')
            ->assertSee('North School')->assertDontSee('South School');
        $this->get('/schools/islamabad/nonexistent')->assertNotFound();
    }
}
