<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolhouseMarketingTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketing_home_links_to_existing_admin_and_keeps_the_directory_home(): void
    {
        $this->withoutVite()->get('https://schoolhouse.pk/')
            ->assertOk()
            ->assertSee('Manage your institute, branch by branch.')
            ->assertSee('https://admin.taleemfinder.pk/login', false);

        $this->get('https://schoolhouse.pk/directory')->assertNotFound();
        $this->getJson('https://schoolhouse.pk/api/admin/platform/demo-requests')->assertNotFound();

        $this->get('https://taleemfinder.pk/')->assertOk()
            ->assertDontSee('Manage your institute, branch by branch.');
    }

    public function test_trial_request_enters_the_existing_admin_queue(): void
    {
        $this->post('https://schoolhouse.pk/trial-requests', [
            'intent' => 'Free trial',
            'name' => 'Demo Contact',
            'institute_name' => 'Example Academy',
            'email' => 'demo@example.com',
            'phone' => '+92 300 0000000',
            'message' => 'Two campuses.',
            'status' => 'converted',
        ])->assertRedirect('https://schoolhouse.pk/#contact')->assertSessionHas('marketing_success');

        $this->assertDatabaseHas('demo_requests', [
            'name' => 'Demo Contact',
            'institute_name' => 'Example Academy',
            'source_site' => 'schoolhouse.pk',
            'status' => 'new',
            'message' => "Request type: Free trial\n\nTwo campuses.",
        ]);
    }

    public function test_invalid_requests_are_rejected_and_intake_is_host_scoped(): void
    {
        $this->from('https://schoolhouse.pk/')->post('https://schoolhouse.pk/trial-requests', [
            'email' => 'invalid',
        ])->assertSessionHasErrors(['intent', 'name', 'institute_name', 'phone', 'email']);

        $this->post('https://taleemfinder.pk/trial-requests')->assertNotFound();
        $this->assertDatabaseCount('demo_requests', 0);
    }

    public function test_trial_intake_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('https://schoolhouse.pk/trial-requests')->assertUnprocessable();
        }

        $this->postJson('https://schoolhouse.pk/trial-requests')->assertTooManyRequests();
    }
}
