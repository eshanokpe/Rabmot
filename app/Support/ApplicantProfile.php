<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Contact details (phone, address, gender) that a customer typed into their
 * service applications. Accounts Rabmot creates at checkout only get a name,
 * email and phone, so this is used to fill in the rest of the user's profile.
 */
class ApplicantProfile
{
    /** Application table => [phone column, email column]. All have address + gender. */
    private const SOURCES = [
        'new_driver_licenses'           => ['phonenumber', 'email'],
        'international_driver_licenses' => ['phonenumber', 'email'],
        'dealer_plate_numbers'          => ['phonenumber', 'email'],
        'vehicle_registrations'         => ['phone', 'email'],
        'change_of_ownerships'          => ['phonenumber', 'emailaddress'],
    ];

    private const GENDERS = ['male', 'female', 'other'];

    /**
     * The most recent non-empty phone, address and gender from the user's applications.
     *
     * @return array{phone: ?string, address: ?string, gender: ?string}
     */
    public static function fromApplications(User $user): array
    {
        $rows = collect();

        foreach (self::SOURCES as $table => [$phoneColumn, $emailColumn]) {
            $rows = $rows->merge(
                DB::table($table)
                    ->where(function ($q) use ($user, $emailColumn) {
                        $q->where('user_id', $user->id)
                          ->orWhere('user_email', $user->email)
                          ->orWhere($emailColumn, $user->email);
                    })
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get([DB::raw("$phoneColumn as phone"), 'address', 'gender', 'created_at'])
            );
        }

        $profile = ['phone' => null, 'address' => null, 'gender' => null];

        foreach ($rows->sortByDesc('created_at') as $row) {
            $phone   = trim((string) $row->phone);
            $address = trim((string) $row->address);
            $gender  = strtolower(trim((string) $row->gender));

            if (!$profile['phone'] && $phone !== '' && strlen($phone) <= 18) {
                $profile['phone'] = $phone;
            }
            if (!$profile['address'] && $address !== '') {
                $profile['address'] = $address;
            }
            if (!$profile['gender'] && in_array($gender, self::GENDERS, true)) {
                $profile['gender'] = $gender;
            }
        }

        return $profile;
    }

    /**
     * Copy application details into the user's profile where the profile is still
     * empty. Never overwrites something the user or an admin already set.
     */
    public static function fillBlanks(User $user): void
    {
        $profile = self::fromApplications($user);

        foreach ($profile as $field => $value) {
            if ($value !== null && blank($user->{$field})) {
                $user->{$field} = $value;
            }
        }

        if ($user->isDirty()) {
            $user->save();
        }
    }
}
