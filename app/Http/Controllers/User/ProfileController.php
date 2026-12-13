<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $reportsCount = $user->items()->count();
        $returnedCount = $user->items()->where('status', ItemStatus::Resolved->value)->count();
        $claimsSentCount = $user->claims()->count();

        return view('user.profile', [
            'user' => $user,
            'reportsCount' => $reportsCount,
            'returnedCount' => $returnedCount,
            'claimsSentCount' => $claimsSentCount,
        ]);
    }

    public function edit(Request $request): View
    {
        return view('user.edit-profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except(['avatar']);
        $oldAvatar = $user->avatar;

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        if (isset($data['avatar']) && ! empty($oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return redirect()->route('profile.show')->with('status', __('messages.flash.profile_updated'));
    }
}
