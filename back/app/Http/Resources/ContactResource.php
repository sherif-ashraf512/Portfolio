<?php

namespace App\Http\Resources;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Contact */
class ContactResource extends JsonResource
{
    use SlimPaginated;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'whatsapp' => $this->whatsapp,
            'message' => $this->message,
            'status' => $this->status,
            'read_notified_at' => $this->read_notified_at,
            'locale' => $this->locale,
            'created_at' => $this->created_at,
        ];
    }
}
