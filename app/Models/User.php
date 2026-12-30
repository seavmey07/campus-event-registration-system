<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // The three allowed role values. Use these names everywhere in the project.
    public const ROLE_ATTENDEE = 'attendee';
    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_ADMIN = 'admin';

    /**
     * The attributes that are mass assignable.
     * 'role' is NOT here on purpose, so a user cannot make themselves admin
     * by sending a role field in the registration form.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Default value for a new user, so it is 'attendee' even before it is read back from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_ATTENDEE,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
        ];
    }

    /**
     * The events this user organizes.
     */
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    /**
     * The registrations this user has made.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * True if the user's role is one of the given roles.
     * Example: $user->hasRole('organizer', 'admin')
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isOrganizer(): bool
    {
        return $this->hasRole(self::ROLE_ORGANIZER);
    }

    public function isAttendee(): bool
    {
        return $this->hasRole(self::ROLE_ATTENDEE);
    }
}
