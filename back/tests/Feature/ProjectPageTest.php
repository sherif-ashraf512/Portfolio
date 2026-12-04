<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectPageTest extends TestCase
{
    use RefreshDatabase;

    private string $dist;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->dist = sys_get_temp_dir().'/portfolio-dist-'.uniqid();
        mkdir($this->dist);

        $metas = '';
        foreach (['description', 'og:type', 'og:title', 'og:description', 'og:url', 'og:image', 'og:image:type', 'og:image:width', 'og:image:height', 'og:image:alt', 'og:locale', 'og:locale:alternate', 'twitter:title', 'twitter:description', 'twitter:image', 'twitter:image:alt'] as $key) {
            $metas .= '<meta property="'.$key.'" content="x" />';
        }
        $links = '<link rel="canonical" href="x" /><link rel="alternate" hreflang="ar" href="x" /><link rel="alternate" hreflang="en" href="x" /><link rel="alternate" hreflang="x-default" href="x" />';
        file_put_contents("{$this->dist}/project.html", '<!doctype html><html lang="ar" dir="rtl"><head><title>x</title>'.$links.$metas.'</head><body><div id="root"></div></body></html>');
        file_put_contents("{$this->dist}/404.html", 'missing page');

        config(['portfolio.front_dist' => $this->dist, 'portfolio.frontend_url' => 'https://site.test']);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("{$this->dist}/*"));
        rmdir($this->dist);
        parent::tearDown();
    }

    #[Test]
    public function a_project_page_carries_its_own_meta_in_both_languages_and_escapes_text(): void
    {
        $project = Project::factory()->create([
            'title' => 'Shop "$1" <b>',
            'summary' => ['ar' => 'وصف المتجر', 'en' => 'A store </script><script>alert(1)</script>'],
            'use_cases' => [['actor' => ['ar' => 'عميل', 'en' => 'Client'], 'items' => ['ar' => ['يطلب'], 'en' => ['Orders']]]],
        ]);

        $en = $this->get("/en/projects/{$project->slug}")->assertOk();
        $html = $en->getContent();
        $this->assertStringContainsString('<html lang="en" dir="ltr">', $html);
        $this->assertStringContainsString("<link rel=\"canonical\" href=\"https://site.test/en/projects/{$project->slug}\"", $html);
        $this->assertStringContainsString('content="article"', $html);
        $this->assertStringContainsString('Shop &quot;$1&quot; &lt;b&gt;', $html);
        $this->assertStringContainsString('<li>Orders</li>', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertEmpty($en->headers->getCookies());

        $this->get("/projects/{$project->slug}")->assertOk()->assertSee('وصف المتجر');
    }

    #[Test]
    public function drafts_and_unknown_slugs_are_real_404s_and_the_sitemap_lists_only_published(): void
    {
        $live = Project::factory()->create();
        $draft = Project::factory()->draft()->create();

        $this->get("/projects/{$draft->slug}")->assertNotFound()->assertSee('missing page');
        $this->get('/en/projects/nope')->assertNotFound();

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString("https://site.test/en/projects/{$live->slug}", $xml);
        $this->assertStringNotContainsString($draft->slug, $xml);
    }

    #[Test]
    public function the_dashboard_saves_use_cases_and_diagrams_and_cleans_up_pictures(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $project = Project::factory()->create(['image' => null]);
        $url = "/api/v1/admin/projects/{$project->slug}";
        $title = ['ar' => 'مخطط', 'en' => 'Flow'];
        $json = ['Accept' => 'application/json'];

        $this->post($url, [
            '_method' => 'PUT',
            'challenge' => ['ar' => '', 'en' => ''],
            'use_cases' => json_encode([['actor' => ['ar' => 'أدمن', 'en' => 'Admin'], 'items' => ['ar' => ['يضيف'], 'en' => ['Adds']]]]),
            'diagrams' => json_encode([['title' => $title, 'code' => 'graph TD; A-->B'], ['title' => $title, 'upload' => 'd1']]),
            'diagram_images' => ['d1' => UploadedFile::fake()->image('d.png', 2600, 1300)],
        ], $json)->assertOk()
            ->assertJsonPath('data.use_cases.0.actor.en', 'Admin')
            ->assertJsonPath('data.diagrams.1.width', 2000)
            ->assertJsonPath('data.diagrams.1.height', 1000);

        $stored = $project->refresh()->diagrams[1]['image'];
        $this->assertNull($project->challenge);
        Storage::disk('public')->assertExists($stored);

        // keeping it by path keeps the file; a path the project doesn't own is ignored
        $this->post($url, ['_method' => 'PUT', 'diagrams' => json_encode([['title' => $title, 'image' => $stored], ['title' => $title, 'code' => 'graph TD; C', 'image' => '../.env']])], $json)->assertOk();
        $this->assertSame($stored, $project->refresh()->diagrams[0]['image']);
        $this->assertNull($project->diagrams[1]['image']);

        // a diagram needs code or a picture
        $this->post($url, ['_method' => 'PUT', 'diagrams' => json_encode([['title' => $title]])], $json)->assertUnprocessable();

        // saving other fields leaves them alone; an empty list removes them and the files
        $this->putJson($url, ['sort_order' => 3])->assertOk();
        $this->assertCount(2, $project->refresh()->diagrams);
        $this->post($url, ['_method' => 'PUT', 'diagrams' => '[]'], $json)->assertOk();
        Storage::disk('public')->assertMissing($stored);
    }

    #[Test]
    public function role_and_timeline_are_edited_in_two_languages_and_clear_when_emptied(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $project = Project::factory()->create();
        $url = "/api/v1/admin/projects/{$project->slug}";

        $this->putJson($url, ['role' => ['ar' => 'مطوّر الباك', 'en' => 'Backend developer'], 'timeline' => ['ar' => '٣ شهور', 'en' => '']])
            ->assertOk();
        $this->getJson("/api/v1/projects/{$project->slug}")
            ->assertJsonPath('data.role.ar', 'مطوّر الباك')
            ->assertJsonPath('data.role.en', 'Backend developer')
            ->assertJsonPath('data.timeline.ar', '٣ شهور');

        $this->putJson($url, ['role' => ['ar' => '', 'en' => ''], 'timeline' => ['ar' => '', 'en' => '']])->assertOk();
        $this->assertNull($project->refresh()->role);
        $this->assertNull($project->timeline);
    }
}
