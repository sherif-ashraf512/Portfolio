<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaginationApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_public_list_pages_through_everything_with_a_slim_meta(): void
    {
        Project::factory()->count(5)->create();

        $r = $this->getJson('/api/v1/projects?per_page=2&page=3')->assertOk();
        $r->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
        $this->assertSame(['meta'], array_values(array_diff(array_keys($r->json()), ['data'])), 'no links/path noise');
        $this->assertArrayNotHasKey('links', $r->json('meta'));
    }

    #[Test]
    public function the_public_default_page_size_comes_from_config(): void
    {
        config(['portfolio.projects.per_page' => 3]);
        Project::factory()->count(5)->create();

        $this->getJson('/api/v1/projects')->assertJsonCount(3, 'data')->assertJsonPath('meta.per_page', 3);
    }

    #[Test]
    public function public_cards_leave_out_the_heavy_detail_fields(): void
    {
        Project::factory()->create();

        $card = $this->getJson('/api/v1/projects')->json('data.0');
        foreach (['client', 'role', 'timeline', 'challenge', 'solution', 'is_published', 'created_at'] as $k) {
            $this->assertArrayNotHasKey($k, $card);
        }
        $this->assertArrayHasKey('image_sm', $card);
    }

    #[Test]
    public function the_dashboard_chooses_the_page_size_and_can_filter_by_kind(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory()->count(25)->create();
        Project::factory()->draft()->count(2)->create(); // drafts are listed for the owner too

        $this->getJson('/api/v1/admin/projects')->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 27);
        $this->getJson('/api/v1/admin/projects?per_page=10&page=3')->assertJsonCount(7, 'data')->assertJsonPath('meta.last_page', 3);
        $this->getJson('/api/v1/admin/projects?per_page=9999')->assertJsonPath('meta.per_page', 100);

        $kindId = Project::first()->kind_id;
        $count = Project::where('kind_id', $kindId)->count();
        $this->getJson("/api/v1/admin/projects?kind_id={$kindId}&per_page=100")->assertJsonPath('meta.total', $count);

        $row = $this->getJson('/api/v1/admin/projects')->json('data.0');
        foreach (['summary', 'challenge', 'created_at'] as $k) {
            $this->assertArrayNotHasKey($k, $row);
        }
        $this->assertArrayHasKey('is_published', $row);
    }

    #[Test]
    public function the_inbox_pages_and_hides_ip_addresses(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Contact::factory()->count(23)->create();

        $r = $this->getJson('/api/v1/admin/contacts?per_page=10&page=3')->assertOk();
        $r->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 23);
        $this->assertArrayNotHasKey('ip_address', $r->json('data.0'));
    }

    #[Test]
    public function the_sidebar_poll_is_light_and_the_overview_asks_for_recent_messages(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Contact::factory()->count(7)->create(['message' => str_repeat('x', 600)]);

        $this->getJson('/api/v1/admin/stats')->assertOk()->assertJsonMissingPath('data.recent_messages');

        $recent = $this->getJson('/api/v1/admin/stats?recent=1')->assertJsonCount(5, 'data.recent_messages')->json('data.recent_messages');
        $this->assertLessThanOrEqual(163, mb_strlen($recent[0]['message']));
    }
}
