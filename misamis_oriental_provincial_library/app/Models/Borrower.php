<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Borrower extends Model
{
    use HasFactory;

    // Verification status constants
    const VERIFICATION_PENDING = 'pending';
    const VERIFICATION_VERIFIED = 'verified';
    const VERIFICATION_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'email',
        'first_name',
        'last_name',
        'middle_name',
        'phone',
        'gender',
        'civil_status',
        'age',
        'id_type',
        'id_number',
        'country',
        'province',
        'city',
        'barangay',
        'street',
        'postal_code',
        'id_image_path',
        'profile_image_url',
        'verification_status',
        'is_active',
        'rejection_field',
        'rejection_reason',
        'rejected_at',
    ];

    /**
     * Get the user associated with the borrower.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the borrowings associated with this borrower.
     */
    public function borrowings()
    {
        return $this->hasMany(Borrowing::class, 'borrower_id');
    }

    /**
     * Get the borrower's full name.
     */
    public function getFullNameAttribute()
    {
        $name = $this->last_name . ', ' . $this->first_name;

        if ($this->middle_name) {
            $name .= ' ' . $this->middle_name;
        }

        return $name;
    }

    /**
     * Get currently borrowed books count.
     */
    public function getCurrentlyBorrowedAttribute()
    {
        return $this->borrowings()
            ->whereNull('returned_at')
            ->count();
    }

    /**
     * Check if the borrower is verified.
     */
    public function isVerified()
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    /**
     * Check if the borrower can borrow books.
     * (Verified and active)
     */
    public function canBorrow()
    {
        return $this->isVerified() && $this->is_active;
    }
}