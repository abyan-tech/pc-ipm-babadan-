<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParticipantRegistrationRequest;
use App\Services\ParticipantVerificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(
        ParticipantRegistrationRequest $request,
        ParticipantVerificationService $verification,
    ): RedirectResponse {
        $attributes = $request->validated();
        $photo = $request->file('profile_photo');
        unset($attributes['profile_photo']);
        $user = $verification->register($attributes, $photo);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Registrasi diterima. Akun Anda menunggu verifikasi administrator.');
    }
}
