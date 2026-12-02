<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Numbers for the dashboard overview (and the unread badge in the sidebar). */
class StatsController extends Controller
{
    /** The sidebar badge polls this, so recent messages only ride along on ?recent=1 (overview page). */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'projects' => Project::count(),
            'published' => Project::published()->count(),
            'messages' => Contact::count(),
            'messages_new' => Contact::where('status', ContactStatus::New)->count(),
            ...($request->boolean('recent') ? ['recent_messages' => Contact::latest()->limit(5)->get()
                ->map(fn (Contact $c) => [...(new ContactResource($c))->resolve(), 'message' => Str::limit($c->message, 160)])] : []),
        ]]);
    }
}
