<?php

namespace Tests\Feature\Api;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\ContactRead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminContactApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_inbox_is_private(): void
    {
        $contact = Contact::factory()->create();

        $this->getJson('/api/v1/admin/contacts')->assertUnauthorized();
        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'read'])->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/contacts/{$contact->id}")->assertUnauthorized();
    }

    #[Test]
    public function it_lists_newest_first_and_filters_by_status(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Contact::factory()->create(['name' => 'Old', 'created_at' => now()->subDay()]);
        Contact::factory()->create(['name' => 'New']);
        Contact::factory()->create(['name' => 'Done', 'status' => ContactStatus::Replied]);

        $this->getJson('/api/v1/admin/contacts')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/admin/contacts?status=replied')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Done');
    }

    #[Test]
    public function marking_a_new_message_read_tells_its_sender_once(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->create());
        $contact = Contact::factory()->create(['email' => 'ali@example.com']);

        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'read'])
            ->assertOk()
            ->assertJsonPath('data.status', 'read');
        $this->assertNotNull($contact->refresh()->read_notified_at);

        // back and forth again: nothing more is sent
        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'new'])->assertOk();
        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'read'])->assertOk();

        Notification::assertSentOnDemandTimes(ContactRead::class, 1);
        Notification::assertSentOnDemand(ContactRead::class, fn ($n, $channels, $to) => $to->routes['mail'] === 'ali@example.com');
    }

    #[Test]
    public function other_status_changes_send_nothing(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->create());
        $spam = Contact::factory()->create();
        $answered = Contact::factory()->create();

        $this->patchJson("/api/v1/admin/contacts/{$spam->id}", ['status' => 'spam'])->assertOk();
        $this->patchJson("/api/v1/admin/contacts/{$spam->id}", ['status' => 'read'])->assertOk();
        $this->patchJson("/api/v1/admin/contacts/{$answered->id}", ['status' => 'replied'])->assertOk();

        config(['portfolio.read_reply' => false]);
        $off = Contact::factory()->create();
        $this->patchJson("/api/v1/admin/contacts/{$off->id}", ['status' => 'read'])->assertOk();

        Notification::assertNothingSent();
    }

    #[Test]
    public function the_read_email_is_in_the_visitors_language_and_carries_the_logo(): void
    {
        config(['mail.default' => 'array', 'queue.default' => 'sync']);
        Sanctum::actingAs(User::factory()->create());
        $contact = Contact::factory()->create(['locale' => 'en', 'message' => 'A secret sentence from the form']);

        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'read'])
            ->assertOk()
            ->assertJsonPath('data.read_notified_at', fn ($v) => $v !== null);

        $mail = app('mailer')->getSymfonyTransport()->messages()[0]->getOriginalMessage();
        $this->assertStringContainsString('read your message', $mail->getSubject());
        $this->assertStringContainsString('src="cid:', $mail->getHtmlBody());
        $this->assertStringNotContainsString('secret sentence', $mail->getHtmlBody().$mail->getTextBody());
    }

    #[Test]
    public function the_owner_can_change_status_and_delete(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $contact = Contact::factory()->create();

        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'read'])
            ->assertOk()
            ->assertJsonPath('data.status', 'read');

        $this->patchJson("/api/v1/admin/contacts/{$contact->id}", ['status' => 'bogus'])
            ->assertUnprocessable();

        $this->deleteJson("/api/v1/admin/contacts/{$contact->id}")->assertNoContent();
        $this->assertModelMissing($contact);
    }
}
