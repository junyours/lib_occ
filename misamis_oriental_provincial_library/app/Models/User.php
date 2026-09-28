<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Staff; 
use App\Models\Borrower;
use App\Models\Borrowing;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'otp',
        'otp_expires_at',
        'reference_code', // ✅ Add reference_code
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'otp_expires_at' => 'datetime',
    ];

    // ==================== RELATIONSHIPS ====================

    /**
     * User has one Staff profile.
     */
    public function staff()
    {
        return $this->hasOne(Staff::class);
    }

    /**
     * User has one Borrower profile.
     */
    public function borrower()
    {
        return $this->hasOne(Borrower::class);
    }

    /**
     * Borrowings where this user is the borrower (linked via user_id).
     * Note: This may be unused; prefer using the borrower() relation.
     */
    public function borrowings()
    {
        return $this->hasMany(Borrowing::class, 'user_id');
    }

    /**
     * Loans processed (issued) by this staff user.
     */
    public function processedLoans()
    {
        return $this->hasMany(Borrowing::class, 'borrowed_by');
    }

    /**
     * ✅ NEW: Manual borrow-out requests created by this staff user.
     */
    public function createdBorrowings()
    {
        return $this->hasMany(Borrowing::class, 'created_by');
    }
    // ✅ NEW: Fine payments received by this staff user
    public function finePaymentsReceived()
    {
        return $this->hasMany(FinePayment::class, 'received_by');
    }
    // ==================== ROLE HELPERS ====================

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isBorrower(): bool
    {
        return $this->role === 'borrower';
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    // ==================== REFERENCE CODE ====================

    /**
     * Generate a unique reference code for staff.
     */
    public static function generateReferenceCode(): string
    {
        do {
            $code = 'STAFF-' . strtoupper(substr(md5(uniqid()), 0, 6));
        } while (self::where('reference_code', $code)->exists());

        return $code;
    }
}