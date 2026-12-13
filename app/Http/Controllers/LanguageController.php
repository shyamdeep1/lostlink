<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LanguageRequest;
use Illuminate\Http\RedirectResponse;

final class LanguageController extends Controller
{
    public function switch(LanguageRequest $request): RedirectResponse
    {
        $locale = $request->validated('locale');
        session(['locale' => $locale]);

        if ($request->user() !== null) {
            $request->user()->update(['language' => $locale]);
        }

        return back();
    }
}
