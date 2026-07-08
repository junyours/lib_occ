<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BorrowerProfileController extends Controller
{
    public function show()
    {
        $borrower = auth()->user()->borrower;
        $user = auth()->user();

        return response()->json([
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'middle_name' => $borrower->middle_name,
            'email' => $user->email,
            'phone' => $borrower->phone,
            'street' => $borrower->street,
            'barangay' => $borrower->barangay,
            'city' => $borrower->city,
            'postal_code' => $borrower->postal_code,
            'verification_status' => $borrower->verification_status,
            'profile_image_url' => $borrower->profile_image_url,
        ]);
    }

    public function update(Request $request)
    {
        $borrower = auth()->user()->borrower;

        $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'street' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
        ]);

        // Update text fields
        $borrower->fill($request->only([
            'first_name', 'last_name', 'phone', 'street', 'barangay', 'city', 'postal_code'
        ]));
        $borrower->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'profile_image_url' => $borrower->profile_image_url,
        ]);
    }

    /**
     * Handle base64 profile image upload (reliable for mobile)
     */
    public function updateProfileImage(Request $request)
    {
        $borrower = auth()->user()->borrower;

        $request->validate([
            'profile_image' => 'required|string',
        ]);

        $imageData = $request->profile_image;
        // Remove base64 header if present (e.g., "data:image/png;base64,")
        if (str_contains($imageData, 'base64,')) {
            $imageData = preg_replace('/^data:image\/(png|jpeg|jpg);base64,/', '', $imageData);
        }
        $imageData = base64_decode($imageData);

        if ($imageData === false) {
            return response()->json(['message' => 'Invalid image data'], 400);
        }

        // Delete old image if exists
        if ($borrower->profile_image_url && Storage::disk('public')->exists($borrower->profile_image_url)) {
            Storage::disk('public')->delete($borrower->profile_image_url);
        }

        // Ensure directory exists
        $directory = 'profile_images';
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        // Generate unique filename
        $fileName = 'profile_' . time() . '_' . uniqid() . '.png';
        $path = $directory . '/' . $fileName;
        Storage::disk('public')->put($path, $imageData);

        $borrower->profile_image_url = $path;
        $borrower->save();

        return response()->json([
            'message' => 'Profile image updated successfully',
            'profile_image_url' => $path,
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Password changed successfully']);
    }
}