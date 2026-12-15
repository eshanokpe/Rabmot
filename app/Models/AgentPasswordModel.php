<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One-time links that let an agent set or reset their password.
 * Only a SHA-256 hash of the token is stored; the plain token goes in the emailed link.
 */
class AgentPasswordModel extends Model
{
    use HasFactory;

    /** How long each kind of link stays valid, in minutes. */
    public const LIFETIME_MINUTES = [
        'welcome' => 72 * 60,      // new account created by an admin
        'admin_reset' => 72 * 60,  // admin clicked "Reset Credentials (Email)"
        'reset' => 60,             // agent used "Forgot password"
    ];

    protected $fillable = [
        'email',
        'token',
        'purpose',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * Create a new link for this email, replacing any earlier ones, and return the plain token.
     */
    public static function issue(string $email, string $purpose = 'reset'): string
    {
        $token = Str::random(64);

        static::where('email', $email)->delete();
        static::create([
            'email' => $email,
            'token' => self::hash($token),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES[$purpose] ?? 60),
        ]);

        return $token;
    }

    /** The unexpired link for this plain token, or null. */
    public static function findValid(?string $token): ?self
    {
        if (! $token) {
            return null;
        }

        return static::where('token', self::hash($token))
            ->where('expires_at', '>', now())
            ->first();
    }

    /** Invalidate every link for this email (after a password is set or changed). */
    public static function clearFor(string $email): void
    {
        static::where('email', $email)->delete();
    }

    /** Hours a link of this kind stays valid, for wording in emails. */
    public static function lifetimeHours(string $purpose): int
    {
        return (int) ceil((self::LIFETIME_MINUTES[$purpose] ?? 60) / 60);
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
