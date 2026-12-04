<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_changes_and_images_stay_private_until_platform_approval(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = User::factory()->create(['is_active' => true]);
        $other = User::factory()->create(['is_active' => true]);
        $group = DB::table('school_groups')->insertGetId(['name' => 'Synthetic', 'slug' => 'synthetic']);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now(), 'listing_status' => 'published']);
        DB::table('school_group_user')->insert(['school_group_id' => $group, 'user_id' => $owner->id, 'role' => 'owner', 'is_active' => true]);
        $url = "/institutions/{$school->slug}/changes";

        $this->actingAs($other)->post($url, ['description' => 'Cross branch'])->assertNotFound();
        $this->actingAs($owner)->get('https://taleemfinder.pk/dashboard')->assertOk()->assertSee('Suggest listing changes');
        $this->get($url)->assertOk()
            ->assertSee('No education levels are configured in Directory Management yet.')
            ->assertSee('No facilities are configured in Directory Management yet.')
            ->assertDontSee('name="fee_level"', false);
        $level = DB::table('education_levels')->insertGetId(['name' => 'Synthetic level', 'slug' => 'synthetic-level']);
        $facility = DB::table('facilities')->insertGetId(['name' => 'Synthetic facility', 'slug' => 'synthetic-facility']);
        $this->get($url)->assertOk()->assertSee('type="checkbox" name="levels[]"', false)->assertSee('type="checkbox" name="facilities[]"', false);
        $this->post($url, [
            'description' => 'Synthetic revised description', 'monthly_fee' => '5000.50',
            'levels' => [$level], 'facilities' => [$facility],
            'logo' => UploadedFile::fake()->image('logo.png'), 'photos' => [UploadedFile::fake()->image('campus.png')],
        ])->assertRedirect('/dashboard');

        $submission = DB::table('listing_changes')->sole();
        $this->get("/institutions/{$school->slug}")->assertDontSee('Synthetic revised description');
        $this->get("/institutions/{$school->slug}/logo")->assertNotFound();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertCount(2, Storage::disk('local')->allFiles());
        $this->get("/listing-change-files/{$submission->id}/0")->assertOk();

        $review = "https://admin.taleemfinder.pk/listing-changes/{$submission->id}";
        $this->actingAs($other)->get("/listing-change-files/{$submission->id}/0")->assertForbidden();
        $this->get('https://admin.taleemfinder.pk/listing-changes')->assertForbidden();
        $this->post($review, ['decision' => 'approved'])->assertForbidden();
        $admin = User::factory()->create(['is_active' => true, 'is_super_admin' => true]);
        $this->withoutVite()->actingAs($admin)->get('https://admin.taleemfinder.pk/listing-changes')
            ->assertOk()->assertInertia(fn ($page) => $page->component('Admin/ListingChangeReviews')
                ->where('records.data.0.changes.description', 'Synthetic revised description')
                ->has('records.data.0.images', 2)->missing('records.data.0.payload'));
        $this->post($review, ['decision' => 'approved'])->assertRedirect('https://admin.taleemfinder.pk/listing-changes');
        $this->get('https://admin.taleemfinder.pk/listing-changes')->assertInertia(fn ($page) => $page
            ->component('Admin/ListingChangeReviews')->has('records.data', 0)
            ->where('message', 'Listing changes approved and published.'));
        $this->post($review, ['decision' => 'approved'])->assertConflict();
        $this->get("/institutions/{$school->slug}")->assertSee('Synthetic revised description');
        $this->get("/institutions/{$school->slug}/logo")->assertOk();
        $this->assertDatabaseHas('school_media', ['school_id' => $school->id, 'is_approved' => true]);
        $this->assertDatabaseHas('school_listing_fees', ['school_id' => $school->id, 'monthly_fee' => '5000.50']);
        $this->assertDatabaseHas('school_education_level', ['school_id' => $school->id, 'education_level_id' => $level]);
        $this->assertDatabaseHas('school_facility', ['school_id' => $school->id, 'facility_id' => $facility]);
        $photo = DB::table('school_media')->where('school_id', $school->id)->value('id');
        $this->get("/institutions/{$school->slug}")->assertOk()
            ->assertSee('data-gallery-photo', false)
            ->assertSee('<dialog class="profile-photo-viewer"', false)
            ->assertSee('Close photo');
        $this->get("/institutions/{$school->slug}/media/{$photo}")->assertOk();

        $this->actingAs($owner)->post($url, ['description' => 'Synthetic declined description'])->assertRedirect('/dashboard');
        $declined = DB::table('listing_changes')->max('id');
        $this->actingAs($admin)->post("https://admin.taleemfinder.pk/listing-changes/{$declined}", ['decision' => 'rejected', 'review_note' => 'Update requested'])
            ->assertRedirect('https://admin.taleemfinder.pk/listing-changes');
        $this->get("/institutions/{$school->slug}")->assertDontSee('Synthetic declined description');
        $this->actingAs($owner)->get($url)->assertSee('Update requested');
    }
}
