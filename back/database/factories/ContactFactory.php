<?php

namespace Database\Factories;

use App\Enums\ContactStatus;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Contact> */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'whatsapp' => '+201012345678',
            'message' => fake()->paragraph(),
            'status' => ContactStatus::New,
            'locale' => 'ar',
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'PHPUnit',
        ];
    }
}
