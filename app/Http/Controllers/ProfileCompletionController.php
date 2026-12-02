<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileCompletionController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.complete', [
            'user' => $request->user(),
        ]);
    }

    public function store(CompleteProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect(route('dashboard', absolute: false));
    }
}
