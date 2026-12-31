<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\AdminPermissionRegistry;
use App\Services\ReferralCodeService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'google_id',
        'name',
        'first_name',
        'email',
        'photo',
        'password',
        'phone',
        'user_type',
        'caste_verification_status',
        'status',
        'admin_notes',
        'age',
        'cast_certificate',
        'respected_person_name',
        'respected_person_mobile_number',
        'occupation',
        'company_name',
        'dept_name',
        'dob',
        'designation',
        'reffral_code',
        'referred_by_user_id',
        'address',
        'nearby_location',
        'pincode',
        'road_number',
        'state',
        'country',
        'city',
        'sector',
        'district',
        'taluka',
        'village',
        'destination',
        'latitude',
        'longitude',
        'blog_access',
        'blog_category_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'cast_certificate',
        'fcm_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'blog_access' => 'boolean',
            // DOB is a calendar date, not an instant in time. Serializing it as
            // YYYY-MM-DD prevents clients from applying a timezone offset and
            // displaying the previous day.
            'dob' => 'date:Y-m-d',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::creating(function ($user) {
            if (! Schema::hasColumn($user->getTable(), 'reffral_code') || $user->reffral_code) {
                return;
            }

            $user->reffral_code = app(ReferralCodeService::class)->generate($user);
        });

        static::saved(function ($user) {
            if ($user->cast_certificate) {
                CasteCertificate::updateOrCreate(
                    ['user_id' => $user->id],
                    ['file_path' => $user->cast_certificate]
                );
            } else {
                CasteCertificate::where('user_id', $user->id)->delete();
            }
        });
    }

    public function adminTeamMember(): HasOne
    {
        return $this->hasOne(AdminTeamMember::class);
    }

    public function isAdminTeamMember(): bool
    {
        if (! Schema::hasTable('admin_team_members')) {
            return false;
        }

        return $this->adminTeamMember()->where('is_active', true)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_type === 'admin'
            && (! Schema::hasTable('admin_team_members') || ! $this->adminTeamMember()->exists());
    }

    public function canViewAreaTree(): bool
    {
        return once(fn () => $this->hasAdminPermission('users.list') || $this->hasAdminPermission('volunteers.list'));
    }

    public function hasAdminPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! Schema::hasTable('admin_team_members')) {
            return false;
        }

        $member = $this->adminTeamMember;
        if (! $member?->is_active) {
            return false;
        }

        if ($member->hasPermission($permission)) {
            return true;
        }

        // Backward compatibility for members saved with the former View/Manage model.
        $module = AdminPermissionRegistry::moduleForPermission($permission);
        if ($member->hasPermission($module.'.manage')) {
            return true;
        }

        return AdminPermissionRegistry::isViewPermission($permission)
            && $member->hasPermission($module.'.view');
    }

    public function canAccessAdminModule(string $module): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach (AdminPermissionRegistry::permissions() as $key => $permission) {
            if ($permission['module'] === $module && $this->hasAdminPermission($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has a specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->user_type === $role;
    }

    /**
     * Check if user is verified
     */
    public function isVerified(): bool
    {
        return $this->caste_verification_status === 'approved';
    }

    /**
     * Get the blogger's blog category.
     */
    public function blogCategory()
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /**
     * Get the user's caste certificate
     */
    public function casteCertificate()
    {
        return $this->hasOne(CasteCertificate::class);
    }

    /**
     * Get the user's business profile
     */
    public function business()
    {
        return $this->hasOne(Business::class);
    }

    /**
     * Get the user's matrimony profile
     */
    public function matrimonyProfile()
    {
        return $this->hasOne(MatrimonyProfile::class);
    }

    /**
     * Get connection requests sent by this user
     */
    public function sentConnectionRequests()
    {
        return $this->hasMany(ConnectionRequest::class, 'sender_id');
    }

    /**
     * Get connection requests received by this user
     */
    public function receivedConnectionRequests()
    {
        return $this->hasMany(ConnectionRequest::class, 'receiver_id');
    }

    /**
     * Get chat conversations for this user
     */
    public function chatConversations()
    {
        return $this->hasMany(ChatConversation::class, 'user1_id')
            ->orWhere('user2_id', $this->id);
    }

    /**
     * Get the user's volunteer profile/activities
     */
    public function volunteer()
    {
        return $this->hasOne(VolunteerProfile::class);
    }

    public function volunteerReferralProfile()
    {
        return $this->hasOne(VolunteerReferralProfile::class);
    }

    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_user_id');
    }

    public function referralReceived()
    {
        return $this->hasOne(Referral::class, 'referred_user_id');
    }

    public function referredUsers()
    {
        return $this->hasMany(User::class, 'referred_by_user_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    /**
     * Get volunteer activities for this user
     */
    public function volunteerActivities()
    {
        return $this->hasMany(VolunteerActivity::class);
    }

    /**
     * Get donations made by this user
     */
    public function donations()
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Get completed donations made by this user
     */
    public function completedDonations()
    {
        return $this->hasMany(Donation::class)->where('status', 'completed');
    }

    /**
     * Get job applications made by this user
     */
    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function webinarRegistrations()
    {
        return $this->hasMany(WebinarRegistration::class);
    }

    /**
     * Get pending job applications made by this user
     */
    public function pendingJobApplications()
    {
        return $this->hasMany(JobApplication::class)->where('status', 'pending');
    }

    /**
     * Get accepted job applications made by this user
     */
    public function acceptedJobApplications()
    {
        return $this->hasMany(JobApplication::class)->where('status', 'accepted');
    }
}
