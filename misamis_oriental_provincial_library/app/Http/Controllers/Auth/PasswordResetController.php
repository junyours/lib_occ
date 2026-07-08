<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class PasswordResetController extends Controller
{
    // Show forgot password form
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    // Send OTP and redirect to OTP page
    public function sendResetOtp(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $user = User::where('email', $request->email)->first();

        // Generate OTP
        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        // Send email
        Mail::send('emails.otp', ['otp' => $otp, 'name' => $user->name], function ($message) use ($user) {
            $message->to($user->email);
            $message->subject('Your OTP for Password Reset');
        });

        // Store user ID and intent in session
        session(['temp_user_id' => $user->id, 'otp_intent' => 'reset']);

        return redirect()->route('otp.show')->with('success', 'OTP sent to your email.');
    }

    // Show reset password form (after OTP verified)
    public function showResetForm()
    {
        $email = session('reset_email');
        if (!$email) {
            return redirect()->route('password.request');
        }
        return view('auth.reset-password-form', compact('email'));
    }

    // Update password
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|confirmed|min:8',
        ]);

        $user = User::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        session()->forget('reset_email');

        return redirect()->route('login')->with('status', 'Password reset successfully. Please login.');
    }
}