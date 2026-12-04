<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CvApiTest extends TestCase
{
    use RefreshDatabase;

    private const JSON = ['Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function pdf(string $name = 'my cv.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    #[Test]
    public function there_is_no_cv_until_one_is_uploaded(): void
    {
        $this->getJson('/api/v1/cv')->assertNotFound();
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonPath('data.cv', null);
    }

    #[Test]
    public function only_the_owner_can_upload_or_delete(): void
    {
        $this->post('/api/v1/admin/cv', ['cv' => $this->pdf()], self::JSON)->assertUnauthorized();
        $this->deleteJson('/api/v1/admin/cv')->assertUnauthorized();
    }

    #[Test]
    public function the_owner_uploads_and_anyone_can_view_or_download_it(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->post('/api/v1/admin/cv', ['cv' => $this->pdf()], self::JSON)->assertCreated()->assertJsonPath('data.name', 'my cv.pdf');

        $this->getJson('/api/v1/settings')->assertOk()->assertJsonStructure(['data' => ['cv' => ['size', 'updated_at']]])->assertJsonMissingPath('data.cv.path');

        $view = $this->get('/api/v1/cv')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringStartsWith('inline', $view->headers->get('Content-Disposition'));

        $download = $this->get('/api/v1/cv?download=1')->assertOk();
        $this->assertStringStartsWith('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('-CV.pdf', $download->headers->get('Content-Disposition'));
    }

    #[Test]
    public function a_new_upload_replaces_the_old_file_and_delete_removes_it(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->post('/api/v1/admin/cv', ['cv' => $this->pdf('old.pdf')], self::JSON)->assertCreated();
        $this->post('/api/v1/admin/cv', ['cv' => $this->pdf('new.pdf')], self::JSON)->assertCreated();
        $this->assertCount(1, Storage::disk('local')->files('cv'));

        $this->deleteJson('/api/v1/admin/cv')->assertNoContent();
        $this->assertCount(0, Storage::disk('local')->files('cv'));
        $this->getJson('/api/v1/cv')->assertNotFound();
    }

    #[Test]
    public function only_a_real_pdf_up_to_5_mb_is_accepted(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // a real upload object: Laravel's fake one guesses the type from the name, we want the content checked
        $tmp = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($tmp, '<?php echo 1;');
        $fake = new UploadedFile($tmp, 'cv.pdf', 'application/pdf', null, true);
        $this->post('/api/v1/admin/cv', ['cv' => $fake], self::JSON)->assertUnprocessable()->assertJsonValidationErrors('cv');

        $big = UploadedFile::fake()->create('cv.pdf', 6000, 'application/pdf');
        $this->post('/api/v1/admin/cv', ['cv' => $big], self::JSON)->assertUnprocessable()->assertJsonValidationErrors('cv');
    }
}
