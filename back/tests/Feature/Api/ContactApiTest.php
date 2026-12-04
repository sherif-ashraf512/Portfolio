<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use App\Notifications\ContactReceived;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function payload(array $override = []): array
    {
        return [
            'name' => 'Ali Hassan',
            'email' => 'ali@example.com',
            'whatsapp' => '+20 10 1234 5678',
            'message' => 'I would like a website for my shop.',
            ...$override,
        ];
    }

    #[Test]
    public function it_stores_the_message_and_emails_the_owner(): void
    {
        Notification::fake();
        config(['portfolio.owner_email' => 'owner@example.com']);

        $this->postJson('/api/v1/contact', $this->payload(), ['Accept-Language' => 'ar'])
            ->assertCreated()
            ->assertJsonPath('message', 'Message received.');

        $this->assertDatabaseHas('contacts', [
            'email' => 'ali@example.com',
            'whatsapp' => '+20 10 1234 5678',
            'status' => 'new',
            'locale' => 'ar',
        ]);

        Notification::assertSentOnDemand(
            NewContactMessage::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.com',
        );
    }

    #[Test]
    public function the_email_goes_to_the_configured_owner_not_the_admin_login(): void
    {
        Notification::fake();
        \App\Models\User::factory()->create(['email' => 'admin@login.test']);
        config(['portfolio.owner_email' => 'inbox@owner.test']);

        $this->postJson('/api/v1/contact', $this->payload())->assertCreated();

        Notification::assertSentOnDemand(
            NewContactMessage::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'inbox@owner.test',
        );
    }

    #[Test]
    public function the_email_is_a_branded_html_message_with_a_text_fallback(): void
    {
        $contact = \App\Models\Contact::create([
            'name' => 'Ali <b>', 'email' => 'ali@example.com', 'whatsapp' => '+20 10 1234 5678',
            'message' => "Line one\nLine <script>two</script>", 'status' => 'new',
        ]);

        $mail = (new NewContactMessage($contact))->toMail(new \Illuminate\Notifications\AnonymousNotifiable);
        $html = (string) $mail->render();

        $this->assertStringContainsString('Reply by email', $html);
        $this->assertStringContainsString('https://wa.me/201012345678', $html);
        $this->assertStringContainsString('Line &lt;script&gt;two&lt;/script&gt;', $html); // escaped
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertSame('ali@example.com', $mail->replyTo[0][0]);
    }

    #[Test]
    public function the_visitor_gets_one_confirmation_per_hour(): void
    {
        Notification::fake();
        config(['portfolio.owner_email' => 'owner@example.com']);

        $this->postJson('/api/v1/contact', $this->payload(), ['Accept-Language' => 'ar'])->assertCreated();
        $this->postJson('/api/v1/contact', $this->payload(['email' => 'ALI@example.com']))->assertCreated();

        Notification::assertSentOnDemandTimes(ContactReceived::class, 1);
        Notification::assertSentOnDemandTimes(NewContactMessage::class, 2);
        Notification::assertSentOnDemand(
            ContactReceived::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'ali@example.com',
        );
    }

    #[Test]
    public function the_confirmation_can_be_switched_off(): void
    {
        Notification::fake();
        config(['portfolio.auto_reply' => false]);

        $this->postJson('/api/v1/contact', $this->payload())->assertCreated();

        Notification::assertSentOnDemandTimes(ContactReceived::class, 0);
    }

    #[Test]
    public function both_emails_carry_the_logo_and_the_confirmation_repeats_nothing_typed(): void
    {
        config(['mail.default' => 'array', 'queue.default' => 'sync', 'portfolio.owner_email' => 'owner@example.com']);

        $this->postJson('/api/v1/contact', $this->payload(['name' => 'Win at www.spam.test', 'message' => 'Buy cheap things now please']), ['Accept-Language' => 'en'])
            ->assertCreated();

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(2, $sent);
        foreach ($sent as $mail) {
            $email = $mail->getOriginalMessage();
            $this->assertCount(1, $email->getAttachments());
            $this->assertStringContainsString('src="cid:', $email->getHtmlBody());
        }

        $confirmation = $sent[1]->getOriginalMessage();
        $this->assertSame('ali@example.com', $confirmation->getTo()[0]->getAddress());
        $this->assertStringContainsString('I got your message', $confirmation->getSubject());
        $everything = $confirmation->getHtmlBody().$confirmation->getTextBody();
        $this->assertStringNotContainsString('spam.test', $everything);
        $this->assertStringNotContainsString('cheap things', $everything);
    }

    #[Test]
    public function every_field_is_required_and_the_message_needs_ten_characters(): void
    {
        $this->postJson('/api/v1/contact', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'whatsapp', 'message']);

        $this->postJson('/api/v1/contact', $this->payload(['whatsapp' => '  ', 'message' => '123456789']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['whatsapp', 'message']);

        $this->postJson('/api/v1/contact', $this->payload(['whatsapp' => '+-- ( ) 12', 'message' => '1234567890']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['whatsapp'])
            ->assertJsonMissingValidationErrors(['message']);

        $this->assertDatabaseCount('contacts', 0);
    }

    #[Test]
    public function it_validates_the_input(): void
    {
        $this->postJson('/api/v1/contact', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'message']);

        $this->postJson('/api/v1/contact', $this->payload(['whatsapp' => 'abc', 'email' => 'nope', 'message' => 'short']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['whatsapp', 'email', 'message']);

        $this->assertDatabaseCount('contacts', 0);
    }

    #[Test]
    public function a_filled_honeypot_looks_successful_but_stores_nothing(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/contact', $this->payload(['website' => 'http://spam.example']))
            ->assertCreated();

        $this->assertDatabaseCount('contacts', 0);
        Notification::assertNothingSent();
    }

    #[Test]
    public function a_mail_failure_does_not_fail_the_request(): void
    {
        config(['portfolio.owner_email' => 'owner@example.com']);
        Notification::shouldReceive('route')->andThrow(new RuntimeException('SMTP down'));

        $this->postJson('/api/v1/contact', $this->payload())->assertCreated();

        $this->assertSame(1, Contact::count()); // saved even though email failed
    }

    #[Test]
    public function it_is_rate_limited_to_three_per_minute(): void
    {
        Notification::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/contact', $this->payload())->assertCreated();
        }

        $this->postJson('/api/v1/contact', $this->payload())->assertStatus(429);
    }
}
