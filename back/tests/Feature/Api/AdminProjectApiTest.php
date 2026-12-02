<?php

namespace Tests\Feature\Api;

use App\Models\Kind;
use App\Models\Project;
use App\Models\User;
use App\Support\ProjectImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminProjectApiTest extends TestCase
{
    use RefreshDatabase;

    private const JSON = ['Accept' => 'application/json'];

    private Kind $kind;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->kind = Kind::factory()->named('موقع', 'Website')->create();
    }

    private function signIn(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return [
            'title' => 'My Project',
            'kind_id' => $this->kind->id,
            'summary' => ['ar' => 'وصف', 'en' => 'Summary'],
            'stack' => ['Laravel', 'Vue'],
            'url' => 'https://example.com',
            ...$override,
        ];
    }

    #[Test]
    public function guests_cannot_touch_anything(): void
    {
        $project = Project::factory()->create();

        $this->getJson('/api/v1/admin/projects')->assertUnauthorized();
        $this->postJson('/api/v1/admin/projects', $this->payload())->assertUnauthorized();
        $this->putJson("/api/v1/admin/projects/{$project->slug}", ['title' => 'x'])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/projects/{$project->slug}")->assertUnauthorized();
    }

    #[Test]
    public function the_owner_sees_drafts_too(): void
    {
        $this->signIn();
        Project::factory()->create();
        Project::factory()->draft()->create();

        $this->getJson('/api/v1/admin/projects')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'is_published', 'sort_order']]]);
    }

    #[Test]
    public function it_creates_a_project_with_a_cover_image(): void
    {
        $this->signIn();

        $this->post('/api/v1/admin/projects', $this->payload([
            'image' => UploadedFile::fake()->image('cover.jpg', 800, 500),
        ]), self::JSON)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'my-project')
            ->assertJsonPath('data.kind.ar', 'موقع')
            ->assertJsonPath('data.kind_id', $this->kind->id);

        $project = Project::firstOrFail();
        $this->assertStringEndsWith('.webp', $project->image);
        Storage::disk('public')->assertExists($project->image);
        Storage::disk('public')->assertExists(ProjectImages::mediumPath($project->image));
        Storage::disk('public')->assertExists(ProjectImages::smallPath($project->image));
    }

    #[Test]
    public function uploads_are_converted_to_webp_at_the_expected_sizes(): void
    {
        $this->signIn();

        // a PNG with a different aspect ratio: it must come out as 16:10 WebP
        $this->post('/api/v1/admin/projects', $this->payload([
            'image' => UploadedFile::fake()->image('shot.png', 2000, 3000),
        ]), self::JSON)->assertCreated()
            ->assertJsonPath('data.image', fn ($url) => str_ends_with($url, '.webp'))
            ->assertJsonPath('data.image_sm', fn ($url) => str_ends_with($url, '-sm.webp'));

        $project = Project::firstOrFail();
        $disk = Storage::disk('public');

        $full = getimagesizefromstring($disk->get($project->image));
        $medium = getimagesizefromstring($disk->get(ProjectImages::mediumPath($project->image)));
        $small = getimagesizefromstring($disk->get(ProjectImages::smallPath($project->image)));

        $this->assertSame('image/webp', $full['mime']);
        $this->assertSame([1600, 1000], [$full[0], $full[1]]);
        $this->assertSame([960, 600], [$medium[0], $medium[1]]);
        $this->assertSame([640, 400], [$small[0], $small[1]]);
    }

    #[Test]
    public function an_image_that_is_not_really_an_image_is_rejected(): void
    {
        $this->signIn();

        $this->post('/api/v1/admin/projects', $this->payload([
            'image' => UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo 1;'),
        ]), self::JSON)->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->assertDatabaseCount('projects', 0);
    }

    #[Test]
    public function slugs_stay_unique(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/admin/projects', $this->payload())->assertJsonPath('data.slug', 'my-project');
        $this->postJson('/api/v1/admin/projects', $this->payload())->assertJsonPath('data.slug', 'my-project-2');
    }

    #[Test]
    public function stack_can_be_a_comma_separated_string(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/admin/projects', $this->payload(['stack' => 'Laravel, Vue , React']))
            ->assertCreated()
            ->assertJsonPath('data.stack', ['Laravel', 'Vue', 'React']);
    }

    #[Test]
    public function it_validates_the_project(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/admin/projects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'kind_id', 'summary', 'stack']);

        // the kind must be one from the owner's list
        $this->postJson('/api/v1/admin/projects', $this->payload(['kind_id' => 9999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kind_id']);

        $this->post('/api/v1/admin/projects', $this->payload([
            'image' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ]), self::JSON)->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->postJson('/api/v1/admin/projects', $this->payload(['url' => 'javascript:alert(1)']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url']);
    }

    #[Test]
    public function a_partial_update_changes_only_what_was_sent_and_keeps_the_slug(): void
    {
        $this->signIn();
        $project = Project::factory()->create(['title' => 'Original', 'sort_order' => 3]);

        $this->patchJson("/api/v1/admin/projects/{$project->slug}", ['title' => 'Renamed', 'is_published' => false])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.slug', $project->slug) // public URLs must never break
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.sort_order', 3);
    }

    #[Test]
    public function replacing_the_image_deletes_the_old_file(): void
    {
        $this->signIn();
        Storage::disk('public')->put('projects/old.jpg', 'x');
        $project = Project::factory()->create(['image' => 'projects/old.jpg']);

        // multipart can't ride a real PUT, so POST + _method spoofing
        $this->post("/api/v1/admin/projects/{$project->slug}", [
            '_method' => 'PUT',
            'image' => UploadedFile::fake()->image('new.jpg'),
        ], self::JSON)->assertOk();

        $project->refresh();
        $this->assertNotSame('projects/old.jpg', $project->image);
        Storage::disk('public')->assertMissing('projects/old.jpg');
        Storage::disk('public')->assertExists($project->image);
    }

    #[Test]
    public function remove_image_clears_it(): void
    {
        $this->signIn();
        Storage::disk('public')->put('projects/old.jpg', 'x');
        $project = Project::factory()->create(['image' => 'projects/old.jpg']);

        $this->patchJson("/api/v1/admin/projects/{$project->slug}", ['remove_image' => true])
            ->assertOk()
            ->assertJsonPath('data.image', null);

        Storage::disk('public')->assertMissing('projects/old.jpg');
    }

    #[Test]
    public function deleting_removes_the_row_and_its_image(): void
    {
        $this->signIn();
        Storage::disk('public')->put('projects/old.jpg', 'x');
        $project = Project::factory()->create(['image' => 'projects/old.jpg']);

        $this->deleteJson("/api/v1/admin/projects/{$project->slug}")->assertNoContent();

        $this->assertModelMissing($project);
        Storage::disk('public')->assertMissing('projects/old.jpg');
    }
    #[Test]
    public function a_small_picture_is_not_blown_up_and_every_size_is_cleaned_up_on_delete(): void
    {
        $this->signIn();

        $this->post('/api/v1/admin/projects', $this->payload([
            'image' => UploadedFile::fake()->image('tiny.png', 800, 500),
        ]), self::JSON)->assertCreated();

        $project = Project::firstOrFail();
        $disk = Storage::disk('public');
        $full = getimagesizefromstring($disk->get($project->image));
        $this->assertSame([800, 500], [$full[0], $full[1]], 'kept at its own size, still 16:10');

        $this->deleteJson("/api/v1/admin/projects/{$project->slug}")->assertNoContent();
        $disk->assertMissing($project->image);
        $disk->assertMissing(ProjectImages::mediumPath($project->image));
        $disk->assertMissing(ProjectImages::smallPath($project->image));
    }

    #[Test]
    public function the_medium_size_is_only_advertised_when_the_file_exists(): void
    {
        Storage::disk('public')->put('projects/legacy.webp', 'x'); // uploaded before the medium size existed
        Project::factory()->create(['image' => 'projects/legacy.webp']);

        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('data.0.image_md', null);

        Storage::disk('public')->put('projects/legacy-md.webp', 'x');
        $this->getJson('/api/v1/projects')->assertJsonPath('data.0.image_md', fn ($u) => str_ends_with($u, 'legacy-md.webp'));
    }
}
