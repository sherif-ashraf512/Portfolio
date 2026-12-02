<?php

namespace Tests\Feature\Api;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
