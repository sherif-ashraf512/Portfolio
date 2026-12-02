<?php

namespace Tests\Feature\Api;

use App\Models\Kind;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminKindApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_blocked(): void
    {
        $this->getJson('/api/v1/admin/kinds')->assertUnauthorized();
        $this->postJson('/api/v1/admin/kinds', [])->assertUnauthorized();
    }

    #[Test]
    public function it_creates_a_kind_with_a_slug_from_the_english_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/admin/kinds', ['name' => ['ar' => 'ألعاب', 'en' => 'Games']])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'games');

        $this->postJson('/api/v1/admin/kinds', ['name' => ['ar' => 'ألعاب 2', 'en' => 'Games']])
            ->assertJsonPath('data.slug', 'games-2');
    }

    #[Test]
    public function both_names_are_required(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/admin/kinds', ['name' => ['ar' => 'فقط']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name.en']);
    }

    #[Test]
    public function the_list_counts_projects_and_published_projects(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kind = Kind::factory()->create();
        Project::factory()->ofKind($kind)->create();
        Project::factory()->ofKind($kind)->draft()->create();

        $this->getJson('/api/v1/admin/kinds')
            ->assertOk()
            ->assertJsonPath('data.0.projects_count', 2)
            ->assertJsonPath('data.0.published_count', 1);
    }

    #[Test]
    public function renaming_keeps_the_slug(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kind = Kind::factory()->named('متجر', 'Shop')->create();

        $this->putJson("/api/v1/admin/kinds/{$kind->id}", ['name' => ['ar' => 'متاجر', 'en' => 'Stores']])
            ->assertOk()
            ->assertJsonPath('data.name.en', 'Stores')
            ->assertJsonPath('data.slug', 'shop');
    }

    #[Test]
    public function a_kind_with_projects_cannot_be_deleted_but_an_empty_one_can(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $used = Kind::factory()->create();
        $empty = Kind::factory()->create();
        Project::factory()->ofKind($used)->create();

        $this->deleteJson("/api/v1/admin/kinds/{$used->id}")->assertStatus(409);
        $this->assertModelExists($used);

        $this->deleteJson("/api/v1/admin/kinds/{$empty->id}")->assertNoContent();
        $this->assertModelMissing($empty);
    }

    #[Test]
    public function the_public_list_only_carries_kinds_that_have_published_projects(): void
    {
        $live = Kind::factory()->named('حي', 'Live')->create();
        $draftOnly = Kind::factory()->named('مسودة', 'Drafts')->create();
        Kind::factory()->named('فاضي', 'Empty')->create();
        Project::factory()->ofKind($live)->create();
        Project::factory()->ofKind($draftOnly)->draft()->create();

        $keys = collect($this->getJson('/api/v1/projects')->json('data'))->pluck('kind.key')->unique()->values()->all();

        $this->assertSame(['live'], $keys); // so the site's filter chips never show an empty kind
    }
}
