<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\StaffResetOtp;

class StaffAuthController extends Controller
{
    /**
     * Step 1: Check reference code and whether password needs setup.
     * (UNCHANGED – still uses reference code)
     */
    public function checkCode(Request $request)
    {
        $request->validate([
            'reference_code' => 'required|string'
        ]);

        $staff = Staff::where('reference_code', $request->reference_code)
            ->where('is_active', true)
            ->first();

        if (!$staff) {
            return response()->json(['message' => 'Invalid reference code'], 404);
        }

        return response()->json([
            'needsPasswordSetup' => is_null($staff->password),
        ]);
    }

    /**
     * Step 2: First-time password creation.
     * (UNCHANGED – still uses reference code)
     */
    public function setupPassword(Request $request)
    {
        $request->validate([
            'reference_code' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $staff = Staff::where('reference_code', $request->reference_code)
            ->where('is_active', true)
            ->first();

        if (!$staff) {
            return response()->json(['message' => 'Invalid reference code'], 404);
        }

        if (!is_null($staff->password)) {
            return response()->json(['message' => 'Password already set. Please login.'], 400);
        }

        // Hash and store password
        $staff->password = Hash::make($request->password);
        $staff->save();

        // Get the associated user (for token creation)
        $user = $staff->user;
        if (!$user) {
            return response()->json(['message' => 'User account not found'], 404);
        }

        $token = $user->createToken('staff-mobile')->plainTextToken;

        // Notify admins
        $this->notifyAdmins($staff, $user, $request->ip());

        return response()->json([
            'token' => $token,
            'staff' => $this->formatStaffData($staff, $user),
        ]);
    }

    /**
     * Step 3: Normal login with EMAIL and password.
     * ✅ CHANGED: Now uses email instead of reference_code.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Find the user by email with role = staff
        $user = User::where('email', $request->email)
                    ->where('role', 'staff')
                    ->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // Get the associated staff record
        $staff = Staff::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if (!$staff) {
            return response()->json(['message' => 'Staff account not found or inactive'], 404);
        }

        // Check password (stored on the Staff model)
        if (!$staff->password || !Hash::check($request->password, $staff->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('staff-mobile')->plainTextToken;

        // Notify admins of login
        $this->notifyAdmins($staff, $user, $request->ip());

        return response()->json([
            'token' => $token,
            'staff' => $this->formatStaffData($staff, $user),
        ]);
    }

    /**
     * Forgot Password: Send OTP to registered email.
     * (UNCHANGED – still uses reference code)
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'reference_code' => 'required|string',
        ]);

        $staff = Staff::where('reference_code', $request->reference_code)->first();
        if (!$staff) {
            return response()->json(['message' => 'Invalid reference code'], 404);
        }

        // Generate 6-digit OTP
        $otp = random_int(100000, 999999);
        $staff->otp = $otp;
        $staff->otp_expires_at = now()->addMinutes(15);
        $staff->save();

        // Send email to the associated user
        $user = $staff->user;
        if (!$user || !$user->email) {
            return response()->json(['message' => 'No email associated with this staff'], 400);
        }

        try {
            Mail::to($user->email)->send(new StaffResetOtp($otp));
        } catch (\Exception $e) {
            \Log::error('Failed to send OTP email: ' . $e->getMessage());
        }

        return response()->json(['message' => 'OTP sent to your registered email']);
    }

    /**
     * Reset Password using OTP.
     * (UNCHANGED – still uses reference code)
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'reference_code' => 'required|string',
            'otp' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $staff = Staff::where('reference_code', $request->reference_code)->first();
        if (!$staff) {
            return response()->json(['message' => 'Invalid reference code'], 404);
        }

        if (!$staff->otp || $staff->otp !== $request->otp || now()->gt($staff->otp_expires_at)) {
            return response()->json(['message' => 'Invalid or expired OTP'], 422);
        }

        // Update password
        $staff->password = Hash::make($request->password);
        $staff->otp = null;
        $staff->otp_expires_at = null;
        $staff->save();

        return response()->json(['message' => 'Password reset successfully. Please login.']);
    }

    /**
     * Authenticated staff can change their password.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $staff = $request->user()->staff;

        if (!$staff || !Hash::check($request->current_password, $staff->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $staff->password = Hash::make($request->new_password);
        $staff->save();

        return response()->json(['message' => 'Password changed successfully']);
    }

    /**
     * Helper: Notify all admins about staff login.
     */
    private function notifyAdmins($staff, $user, $ip)
    {
        $admins = User::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            AdminNotification::create([
                'admin_id' => $admin->id,
                'notifiable_type' => Staff::class,
                'notifiable_id' => $staff->id,
                'type' => 'staff_login',
                'title' => 'Staff Login',
                'message' => "Staff member {$user->name} logged in at " . now()->format('g:i A'),
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $user->name,
                    'login_time' => now()->toDateTimeString(),
                    'ip_address' => $ip,
                ],
            ]);
        }
    }

    /**
     * Helper: Format staff data for JSON response.
     */
    private function formatStaffData($staff, $user)
    {
        return [
            'id' => $staff->id,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'reference_code' => $staff->reference_code,
            'phone' => $staff->phone,
            'library_role' => $staff->library_role,
            'id_number' => $staff->id_number,
        ];
    }
}