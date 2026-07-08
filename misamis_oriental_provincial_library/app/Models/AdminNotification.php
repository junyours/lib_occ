<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    use HasFactory;

    protected $table = 'admin_notifications';

    protected $fillable = [
        'admin_id',
        'notifiable_type',
        'notifiable_id',
        'type',
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Create notification for borrower registration (ALL ADMINS)
     */
    public static function createForBorrowerRegistration($borrower)
    {
        $admins = User::where('role', 'admin')->get();
        $notifications = [];

        foreach ($admins as $admin) {
            $notifications[] = self::create([
                'admin_id' => $admin->id,
                'notifiable_type' => Borrower::class,
                'notifiable_id' => $borrower->id,
                'type' => 'borrower_registration',
                'title' => 'New Borrower Registration',
                'message' =>
                    $borrower->first_name . ' ' . $borrower->last_name .
                    ' (' . ucfirst($borrower->borrower_type) . ') has registered and needs verification.',

                'data' => [
                    'borrower_id' => $borrower->id,
                    'borrower_type' => $borrower->borrower_type,
                    'verification_status' => $borrower->verification_status,
                ],
            ]);
        }

        return $notifications[0] ?? null;
    }

    /**
     * Create notification for staff login (ALL ADMINS)
     */
    public static function createForStaffLogin($staff)
    {
        $admins = User::where('role', 'admin')->get();
        $notifications = [];

        foreach ($admins as $admin) {
            $notifications[] = self::create([
                'admin_id' => $admin->id,
                'notifiable_type' => Staff::class,
                'notifiable_id' => $staff->id,
                'type' => 'staff_login',
                'title' => 'Staff Login',
                'message' =>
                    "Staff member {$staff->user->name} logged in at " .
                    now()->format('g:i A'),

                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'login_time' => now()->toDateTimeString(),
                ],
            ]);
        }

        return $notifications[0] ?? null;
    }
}