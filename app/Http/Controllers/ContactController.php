<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ContactController extends Controller
{
    public function show(): View
    {
        return view('pages.contact');
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        ContactMessage::create([
            ...$request->validated(),
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('contact')->with('status', __('messages.flash.contact_received'));
    }
}
