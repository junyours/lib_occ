<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Borrower;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class BorrowerAuthController extends Controller
{
    // =========================
    // REGISTER
    // =========================
    public function register(Request $request)
    {
        Log::info('Registration attempt', [
            'email' => $request->email,
            'has_id_image' => $request->hasFile('id_image'),
            'country' => $request->country,
            'province' => $request->province,
            'city' => $request->city,
        ]);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'required|string|size:11',
            'gender' => 'required|in:male,female,prefer_not_to_say',
            'civil_status' => 'required|in:single,married,widowed,separated,annulled',
            'id_type' => 'required|string',
            'id_number' => 'required|string',
            'id_image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'country' => 'required|string',
            'province' => 'required|string',
            'city' => 'required|string',
            'barangay' => 'required|string',
            'street' => 'required|string',
            'postal_code' => 'required|string',
            'password' => 'required|min:8|confirmed',
        ]);

        // Upload ID image
        $idImagePath = null;
        if ($request->hasFile('id_image')) {
            $idImagePath = $request->file('id_image')->store('id_images', 'public');
        }

        // Create user
        $user = User::create([
            'name' => $request->first_name . ' ' . $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'borrower',
        ]);

        // ✅ Create borrower WITH email copied from user
        $borrower = Borrower::create([
            'user_id' => $user->id,
            'email' => $request->email,  // <--- populate borrower email
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'middle_name' => $request->middle_name,
            'phone' => $request->phone,
            'gender' => $request->gender,
            'civil_status' => $request->civil_status,
            'id_type' => $request->id_type,
            'id_number' => $request->id_number,
            'id_image_path' => $idImagePath,
            'country' => $request->country,
            'province' => $request->province,
            'city' => $request->city,
            'barangay' => $request->barangay,
            'street' => $request->street,
            'postal_code' => $request->postal_code,
            'verification_status' => 'pending', // all new registrations require admin approval
            'is_active' => true,
        ]);

        // Send admin notification (optional)
        $notification = AdminNotification::createForBorrowerRegistration($borrower);
        Log::info('📢 Admin notification created', [
            'notification_id' => $notification->id ?? null,
            'borrower_id' => $borrower->id,
        ]);

        // Generate OTP
        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::send('emails.otp', [
            'otp' => $otp,
            'name' => $borrower->first_name
        ], function ($message) use ($user) {
            $message->to($user->email);
            $message->subject('Your OTP for Library System');
        });

        return response()->json([
            'message' => 'Registration successful. OTP sent to your email.',
            'verification_status' => $borrower->verification_status,
            'email' => $user->email
        ], 201);
    }

    // =========================
    // LOGIN (unchanged – uses user email)
    // =========================
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', 'borrower')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $borrower = $user->borrower;

        if (!$borrower || !$borrower->is_active) {
            return response()->json(['message' => 'Account inactive'], 403);
        }

        if ($borrower->verification_status !== 'rejected' && !$borrower->is_active) {
        return response()->json(['message' => 'Account inactive'], 403);
        }
        // if ($borrower->verification_status !== 'verified') {
        //     return response()->json([
        //         'message' => 'Account pending verification. Wait for admin approval.'
        //     ], 403);
        // }

        $token = $user->createToken('borrower-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'borrower' => [
                'id' => $borrower->id,
                'first_name' => $borrower->first_name,
                'last_name' => $borrower->last_name,
                'email' => $user->email,
                'verification_status' => $borrower->verification_status,
            ]
        ]);
    }

    // =========================
    // SEND OTP (unchanged)
    // =========================
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $user = User::where('email', $request->email)->first();
        $borrower = $user->borrower;

        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::send('emails.otp', [
            'otp' => $otp,
            'name' => $borrower->first_name
        ], function ($message) use ($user) {
            $message->to($user->email);
            $message->subject('Your OTP for Library System');
        });

        return response()->json([
            'message' => 'OTP sent successfully'
        ]);
    }

    // =========================
    // VERIFY OTP (unchanged)
    // =========================
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (
            !$user ||
            !$user->otp ||
            $user->otp != $request->otp ||
            now()->gt($user->otp_expires_at)
        ) {
            return response()->json(['message' => 'Invalid or expired OTP'], 401);
        }

        $user->otp = null;
        $user->otp_expires_at = null;
        $user->save();

        $token = $user->createToken('borrower-token')->plainTextToken;

        $borrower = $user->borrower;

        return response()->json([
            'token' => $token,
            'borrower' => [
                'id' => $borrower->id,
                'first_name' => $borrower->first_name,
                'last_name' => $borrower->last_name,
                'email' => $user->email,
                'verification_status' => $borrower->verification_status,
            ]
        ]);
    }

    // =========================
    // FORGOT PASSWORD - SEND OTP (unchanged)
    // =========================
    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();
        $borrower = $user->borrower;

        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::send('emails.otp', [
            'otp' => $otp,
            'name' => $borrower->first_name
        ], function ($message) use ($user) {
            $message->to($user->email);
            $message->subject('Password Reset OTP');
        });

        return response()->json([
            'message' => 'OTP sent to your email'
        ]);
    }

    // =========================
    // RESET PASSWORD (unchanged)
    // =========================
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|digits:6',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (
            !$user ||
            $user->otp !== $request->otp ||
            now()->gt($user->otp_expires_at)
        ) {
            return response()->json(['message' => 'Invalid or expired OTP'], 401);
        }

        $user->password = Hash::make($request->password);
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->save();

        return response()->json([
            'message' => 'Password reset successfully'
        ]);
    }

    // =========================
    // RESUBMIT REJECTED VERIFICATION
    // =========================
    public function resubmitVerification(Request $request)
    {
        $borrower = auth()->user()->borrower;
        if (!$borrower || $borrower->verification_status !== 'rejected') {
            return response()->json(['message' => 'No rejected verification to resubmit.'], 400);
        }

        $field = $borrower->rejection_field;
        if (!$field) {
            return response()->json(['message' => 'No rejection field specified.'], 400);
        }

        // Validate based on the rejected field
        $rules = [];
        if ($field === 'id_image') {
            $rules['id_image'] = 'required|image|mimes:jpeg,png,jpg|max:2048';
        } else {
            $rules['value'] = 'required|string|max:255';
        }

        $validated = $request->validate($rules);

        // Update the borrower
        if ($field === 'id_image') {
            $path = $request->file('id_image')->store('id_images', 'public');
            $borrower->id_image_path = $path;
        } else {
            // Map field to column (assumes field name matches column)
            $column = $field;
            $borrower->$column = $validated['value'];
        }

        // Clear rejection data and set status to pending
        $borrower->verification_status = 'pending';
        $borrower->rejection_field = null;
        $borrower->rejection_reason = null;
        $borrower->rejected_at = null;
        $borrower->save();

        // Notify admins
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            AdminNotification::create([
                'admin_id'          => $admin->id,
                'notifiable_type'   => Borrower::class,
                'notifiable_id'     => $borrower->id,
                'type'              => 'borrower_resubmitted',
                'title'             => 'Borrower Resubmitted Verification',
                'message'           => "Borrower {$borrower->full_name} has resubmitted their verification for {$field}.",
                'data'              => ['borrower_id' => $borrower->id, 'field' => $field],
            ]);
        }

        return response()->json(['message' => 'Verification resubmitted successfully.']);
    }
}