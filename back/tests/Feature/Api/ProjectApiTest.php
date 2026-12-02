<?php

namespace Tests\Feature\Api;

use App\Models\Kind;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_lists_only_published_projects_in_manual_order(): void
    {
        Project::factory()->create(['title' => 'Second', 'sort_order' => 2]);
        Project::factory()->create(['title' => 'First', 'sort_order' => 1]);
        Project::factory()->draft()->create(['title' => 'Hidden draft']);

        $this->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'First')
            ->assertJsonPath('data.1.title', 'Second');
    }

    #[Test]
    public function it_returns_translatable_fields_as_ar_en_objects(): void
    {
        Project::factory()->create();

        $this->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonStructure(['data' => [['slug', 'title', 'kind' => ['key', 'ar', 'en', 'order'], 'summary' => ['ar', 'en'], 'stack', 'url', 'image', 'is_featured']]])
            ->assertJsonMissingPath('data.0.is_published') // owner-only field
            ->assertJsonMissingPath('data.0.id');
    }

    #[Test]
    public function it_filters_by_kind_and_by_featured(): void
    {
        $shop = Kind::factory()->named('متجر', 'E-commerce')->create();
        $dash = Kind::factory()->named('لوحة', 'Dashboard')->create();
        Project::factory()->ofKind($shop)->featured()->create(['title' => 'Shop']);
        Project::factory()->ofKind($dash)->create(['title' => 'Admin']);

        $this->getJson('/api/v1/projects?kind=dashboard')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Admin');

        $this->getJson('/api/v1/projects?featured=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Shop');
    }

    #[Test]
    public function edits_show_up_immediately_and_unchanged_data_answers_304(): void
    {
        $project = Project::factory()->create(['title' => 'Before']);

        $first = $this->getJson('/api/v1/projects')->assertOk();
        $etag = $first->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->assertStringContainsString('no-cache', $first->headers->get('Cache-Control'));

        // nothing changed: the browser's copy is still good (empty 304)
        $this->getJson('/api/v1/projects', ['If-None-Match' => $etag])->assertStatus(304);

        // the owner edits the project: the very next request returns the new data
        $project->update(['title' => 'After']);

        $this->getJson('/api/v1/projects', ['If-None-Match' => $etag])
            ->assertOk()
            ->assertJsonPath('data.0.title', 'After');
    }

    #[Test]
    public function it_caps_per_page(): void
    {
        $this->getJson('/api/v1/projects?per_page=100000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    #[Test]
    public function show_returns_the_project_and_another_random_slug(): void
    {
        $a = Project::factory()->create(['title' => 'Alpha']);
        $b = Project::factory()->create(['title' => 'Beta']);

        $this->getJson("/api/v1/projects/{$a->slug}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Alpha')
            ->assertJsonPath('meta.random_slug', $b->slug);
    }

    #[Test]
    public function show_hides_drafts_and_unknown_slugs_with_a_clean_404(): void
    {
        $draft = Project::factory()->draft()->create();

        $this->getJson("/api/v1/projects/{$draft->slug}")
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        $this->getJson('/api/v1/projects/nope')->assertNotFound();
    }
}
