<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\User;

class OtpController extends Controller
{
    public function show()
    {
        return view('auth.otp');
    }

    public function verify(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);

        $userId = session('temp_user_id');

        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        $intent = session('otp_intent', 'login'); // login or reset

        if (
            $user &&
            $user->otp &&
            $user->otp_expires_at > now() &&
            $user->otp === $request->otp
        ) {
            // Clear OTP
            $user->otp = null;
            $user->otp_expires_at = null;
            $user->save();

            // Remove temp session
            session()->forget('temp_user_id');

            // =========================
            // RESET PASSWORD FLOW
            // =========================
            if ($intent === 'reset') {
                session()->forget('otp_intent');

                // Store email for reset form
                session(['reset_email' => $user->email]);

                return redirect()->route('password.reset.form');
            }

            // =========================
            // LOGIN FLOW
            // =========================
            Auth::login($user);
            $request->session()->regenerate();

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'staff') {
                return redirect()->route('staff.dashboard');
            } else {
                return redirect()->route('dashboard');
            }
        }

        return back()->withErrors(['otp' => 'Invalid or expired OTP.']);
    }

    // =========================
    // RESEND OTP
    // =========================
    public function resend(Request $request)
    {
        $userId = session('temp_user_id');

        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (!$user) {
            return redirect()->route('login');
        }

        $otp = rand(100000, 999999);

        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::send('emails.otp', [
            'otp' => $otp,
            'name' => $user->name
        ], function ($message) use ($user) {
            $message->to($user->email);
            $message->subject('Your OTP for Library System');
        });

        return redirect()->route('otp.show')
            ->with('success', 'A new OTP has been sent to your email.');
    }

    // =========================
    // OPTIONAL: SHOW RESET FORM
    // =========================
    public function showResetForm()
    {
        $email = session('reset_email');

        if (!$email) {
            return redirect()->route('login');
        }

        return view('auth.reset-password', compact('email'));
    }
}