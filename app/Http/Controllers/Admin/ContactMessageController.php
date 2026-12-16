<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateContactMessageRequest;
use App\Models\ContactMessage;
use App\Services\Admin\ContactMessageAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(private ContactMessageAdminService $messages) {}

    public function index(Request $request): View
    {
        return view('contact-messages.index', $this->messages->inbox($request->only(['status', 'search'])));
    }

    public function show(Request $request, ContactMessage $contactMessage): View
    {
        return view('contact-messages.show', [
            'message' => $this->messages->open($contactMessage, $request->user()),
            'statuses' => ContactMessage::STATUSES,
        ]);
    }

    public function update(UpdateContactMessageRequest $request, ContactMessage $contactMessage): RedirectResponse
    {
        $this->messages->update($contactMessage, $request->validated(), $request->user());

        return back()->with('success', 'Message updated.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $this->messages->delete($contactMessage);

        return redirect()->route('contact-messages.index')->with('success', 'Message deleted.');
    }
}
