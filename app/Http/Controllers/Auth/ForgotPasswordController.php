<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Mail\ResetPasswordMail;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(ForgotPasswordRequest $request): RedirectResponse
    {
        if (config('mail.default') === 'log') {
            Log::warning('Password reset email is unavailable because the mail driver is log.');

            return back()->withErrors(['email' => 'Layanan email belum dikonfigurasi. Hubungi administrator.']);
        }

        try {
            $status = Password::sendResetLink($request->validated(), function (CanResetPassword $user, string $token): void {
                $url = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);

                try {
                    Mail::to($user->getEmailForPasswordReset())->send(new ResetPasswordMail($url));
                } catch (TransportExceptionInterface $exception) {
                    Password::broker()->deleteToken($user);

                    throw $exception;
                }

                event(new PasswordResetLinkSent($user));
            });
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->withErrors(['email' => 'Email reset gagal dikirim. Silakan coba lagi.']);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
