<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Contacts\StoreContactAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    /** POST /api/v1/contact */
    public function store(StoreContactRequest $request, StoreContactAction $store): JsonResponse
    {
        // Honeypot: a filled hidden field means a bot. Pretend it worked, store nothing.
        if (filled($request->input('website'))) {
            return response()->json(['message' => 'Message received.'], 201);
        }

        $contact = $store->execute(
            $request->safe()->except('website'),
            $request->ip(),
            $request->userAgent(),
            $request->getPreferredLanguage(['ar', 'en']),
        );

        return response()->json([
            'message' => 'Message received.',
            'data' => ['id' => $contact->id],
        ], 201);
    }
}
