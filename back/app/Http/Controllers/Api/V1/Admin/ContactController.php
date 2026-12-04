<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Contacts\UpdateContactStatusAction;
use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use App\Support\PerPage;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

/** Owner only (auth:sanctum): the inbox. */
class ContactController extends Controller
{
    /** GET /admin/contacts?status=new&page=2&per_page=20 */
    public function index(Request $request): ResourceCollection
    {
        $status = ContactStatus::tryFrom((string) $request->query('status'));

        return ContactResource::collection(
            Contact::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(PerPage::from($request, config('portfolio.admin.per_page'), config('portfolio.admin.max_per_page')))
                ->withQueryString(),
        );
    }

    /** PATCH /admin/contacts/{id}  { "status": "read" } */
    public function update(UpdateContactRequest $request, Contact $contact, UpdateContactStatusAction $update): ContactResource
    {
        return new ContactResource($update->execute($contact, ContactStatus::from($request->validated('status'))));
    }

    public function destroy(Contact $contact): Response
    {
        $contact->delete();

        return response()->noContent();
    }
}
