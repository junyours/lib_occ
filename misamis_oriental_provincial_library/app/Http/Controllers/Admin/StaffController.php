<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Mail\StaffReferenceCodeMail;
use Illuminate\Support\Facades\Mail;

class StaffController extends Controller
{
    // Show only active staff (main staff list)
    public function index(Request $request)
    {
        $query = Staff::with('user')->where('is_active', true);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('id_number', 'like', "%{$search}%");
            });
        }

        $staff = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('admin.staff.index', compact('staff'));
    }

    // Archive page: show deactivated (inactive) staff
    public function archive(Request $request)
    {
        $query = Staff::with('user')->where('is_active', false);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('id_number', 'like', "%{$search}%");
            });
        }

        $staff = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('admin.staff.archive', compact('staff'));
    }

    public function create()
    {
        return view('admin.staff.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name'  => 'required|string|max:255',
            'last_name'   => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'email'       => 'required|email|unique:users',
            'id_number'   => 'required|string|unique:staff,id_number',
            'phone'       => 'nullable|string|max:20',
            'hire_date'   => 'nullable|date',
        ]);

        // Build the full name from the three parts
        $fullName = trim(
            $request->first_name . ' ' .
            ($request->middle_name ? $request->middle_name . ' ' : '') .
            $request->last_name
        );

        // Create User account
        $user = User::create([
            'name'     => $fullName,
            'email'    => $request->email,
            'password' => Hash::make(Str::random(16)),
            'role'     => 'staff',
        ]);

        // Create Staff record with generated reference code
        $staff = Staff::create([
            'user_id'        => $user->id,
            'id_number'      => $request->id_number,
            'phone'          => $request->phone,
            'hire_date'      => $request->hire_date,
            'reference_code' => $this->generateReferenceCode(),
            'is_active'      => true,
        ]);

        // ✅ Send the email with the reference code
        Mail::to($user->email)->send(new StaffReferenceCodeMail($user->name, $staff->reference_code));

        return redirect()->route('admin.staff.index')
            ->with('success', "Staff created. Reference: {$staff->reference_code}");
    }

    public function show(Staff $staff)
    {
        $staff->load('user');
        return view('admin.staff.show', compact('staff'));
    }

    public function edit(Staff $staff)
    {
        $staff->load('user');
        return view('admin.staff.edit', compact('staff'));
    }

    public function update(Request $request, Staff $staff)
    {
    $request->validate([
        'first_name'  => 'required|string|max:255',
        'last_name'   => 'required|string|max:255',
        'middle_name' => 'nullable|string|max:255',
        'email'       => 'required|email|unique:users,email,' . $staff->user->id,
        'phone'       => 'nullable|string|max:20',
        // ❌ 'id_number' and 'hire_date' removed — locked fields
    ]);

    // Build the full name from the three parts
    $fullName = trim(
        $request->first_name . ' ' .
        ($request->middle_name ? $request->middle_name . ' ' : '') .
        $request->last_name
    );

    // Update User
    $staff->user->update([
        'name'  => $fullName,
        'email' => $request->email,
    ]);

    // Update Staff — only editable fields
    $staff->update([
        'phone' => $request->phone,
        // ❌ id_number and hire_date are intentionally NOT updated
    ]);

    return redirect()->route('admin.staff.index')
        ->with('success', 'Staff updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        $staff->update(['is_active' => false]);
        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff deactivated.');
    }

    public function activate(Staff $staff)
    {
        $staff->update(['is_active' => true]);
        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff activated.');
    }

    private function generateReferenceCode()
    {
        do {
            $code = 'STAFF-' . strtoupper(substr(md5(uniqid()), 0, 6));
        } while (Staff::where('reference_code', $code)->exists());

        return $code;
    }
}