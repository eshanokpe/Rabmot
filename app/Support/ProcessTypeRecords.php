<?php

namespace App\Support;

use App\Models\ChangeOfOwnership;
use App\Models\DealerPlateNumber;
use App\Models\DriverLicenseRenewal;
use App\Models\InternationalDriverLicense;
use App\Models\NewDriverLicense;
use App\Models\OtherPermit;
use App\Models\VehiclePaperRenewal;
use App\Models\VehicleRegistration;

/**
 * What a super admin may edit on each admin Process Type detail page, and
 * where each service's uploaded documents live.
 *
 * Process ID, customer email, process type, created date, amount and
 * payment status are never editable, so they are simply not listed here.
 */
class ProcessTypeRecords
{
    public const GENDERS = ['Male', 'Female'];
    public const MARITAL_STATUSES = ['Single', 'Married', 'Divorced', 'Widowed'];

    /**
     * fields: column => [label, type]; type is text|email|date|textarea|gender|marital.
     *         A "relation" key edits that related record instead (Change of Ownership
     *         shows the owner's details from the linked vehicle).
     * files:  column => label, documents a super admin can replace and anyone
     *         with access can download.
     */
    public static function services(): array
    {
        $person = [
            'firstname' => ['First Name', 'text'],
            'middlename' => ['Middle Name', 'text'],
            'lastname' => ['Last Name', 'text'],
        ];

        return [
            'vehicle_licence_renewal' => [
                'label' => 'Vehicle Licence Renewal',
                'model' => VehiclePaperRenewal::class,
                'fields' => [
                    'vehicleCategory' => ['Vehicle Category', 'text'],
                    'vehicleType' => ['Vehicle Type', 'text'],
                ],
                'files' => [],
            ],
            'new_vehicle_registration' => [
                'label' => 'New Vehicle Registration',
                'model' => VehicleRegistration::class,
                'fields' => [
                    'plateNumberType' => ['Plate Number Type', 'text'],
                    'preferredNumber' => ['Vehicle Preferred Number', 'text'],
                ],
                'files' => [],
            ],
            'change_of_ownership' => [
                'label' => 'Change of Ownership',
                'model' => ChangeOfOwnership::class,
                'fields' => [
                    'vehicle_category' => ['Vehicle Category', 'text'],
                    'ownerfullname' => ['Full Name', 'text', 'relation' => 'addVehicleOwnership'],
                    'address' => ['Address', 'textarea', 'relation' => 'addVehicleOwnership'],
                    'phonenumber' => ['Phone Number', 'text', 'relation' => 'addVehicleOwnership'],
                    'gender' => ['Gender', 'gender', 'relation' => 'addVehicleOwnership'],
                    'occupation' => ['Occupation', 'text', 'relation' => 'addVehicleOwnership'],
                    'vehiclelicenseexpiry_date' => ['Vehicle License Expiry', 'date'],
                    'insuranceexpiry' => ['Insurance Expiry', 'date'],
                    'roadworthinessexpiry' => ['Roadworthiness Expiry', 'date'],
                    'hackneypermitexpiry' => ['Hackney Permit Expiry', 'date'],
                    'statecarriagepermitexpiry' => ['State Carriage Permit Expiry', 'date'],
                    'hackneydutypermitexpiry' => ['Hackney Duty Permit Expiry', 'date'],
                    'localgovernmentpermitexpiry' => ['Local Government Permit Expiry', 'date'],
                ],
                'files' => [
                    'vehiclelicensepapers' => 'Vehicle License Papers',
                    'proofofownership' => 'Proof of Ownership',
                    'agreement' => 'Agreement',
                    'meansofid' => 'Means of ID',
                ],
                // Older requests kept these papers on the linked vehicle instead
                'file_fallback_relation' => 'addVehicleOwnership',
            ],
            'new_drivers_licence' => [
                'label' => "New Driver's Licence",
                'model' => NewDriverLicense::class,
                'fields' => $person + [
                    'mothermaidenname' => ["Mother's Maiden Name", 'text'],
                    'email' => ['Applicant Email', 'email'],
                    'gender' => ['Gender', 'gender'],
                    'dateofbirth' => ['Date of Birth', 'date'],
                    'phonenumber' => ['Phone Number', 'text'],
                    'maritalstatus' => ['Marital Status', 'marital'],
                    'state' => ['State of Origin', 'text'],
                    'localgovernment' => ['Local Government of State of Origin', 'text'],
                    'localgovtplaceofbirth' => ['Local Government of Place of Birth', 'text'],
                    'address' => ['Residential Address', 'textarea'],
                    'bloodgroup' => ['Blood Group', 'text'],
                    'height' => ['Height', 'text'],
                    'nextofkinname' => ['Next of Kin Name', 'text'],
                    'nextofkinphonenumber' => ['Next of Kin Phone Number', 'text'],
                ],
                'files' => [],
            ],
            'drivers_licence_renewal' => [
                'label' => "Driver's Licence Renewal",
                'model' => DriverLicenseRenewal::class,
                'fields' => $person + [
                    'dob' => ['Date of Birth', 'date'],
                    'email' => ['Email', 'email'],
                    'phone' => ['Phone Number', 'text'],
                    'address' => ['Address', 'textarea'],
                ],
                'files' => ['document' => 'Document'],
            ],
            'international_drivers_licence' => [
                'label' => "International Driver's Licence",
                'model' => InternationalDriverLicense::class,
                'fields' => $person + [
                    'email' => ['Email', 'email'],
                    'gender' => ['Gender', 'gender'],
                    'dateofbirth' => ['Date of Birth', 'date'],
                    'maritalstatus' => ['Marital Status', 'marital'],
                    'phonenumber' => ['Phone Number', 'text'],
                    'state' => ['State', 'text'],
                    'localgovernment' => ['Local Government', 'text'],
                    'localgovtplaceofbirth' => ['Local Govt. Place of Birth', 'text'],
                    'address' => ['Address', 'textarea'],
                ],
                'files' => ['passport' => 'Passport'],
            ],
            'last_plate_number' => [
                'label' => 'Last Plate Number',
                'model' => DealerPlateNumber::class,
                'fields' => [
                    'fullname' => ['Full Name', 'text'],
                    'companyName' => ['Company Name', 'text'],
                    'email' => ['Email', 'email'],
                    'phonenumber' => ['Phone Number', 'text'],
                    'gender' => ['Gender', 'gender'],
                    'maritalstatus' => ['Marital Status', 'marital'],
                    'dateofbirth' => ['Date of Birth', 'date'],
                    'placeofbirth' => ['Place of Birth', 'text'],
                    'state' => ['State', 'text'],
                    'localgovernment' => ['Local Government', 'text'],
                    'address' => ['Address', 'textarea'],
                ],
                'files' => [
                    'passport' => 'Passport',
                    'caccertificate' => 'CAC Certificate',
                    'companyletterhead' => 'Company Letterhead',
                ],
            ],
            'other_permits' => [
                'label' => 'Other Permits',
                'model' => OtherPermit::class,
                'fields' => $person + [
                    'mothermaidenname' => ["Mother's Maiden Name", 'text'],
                    'email' => ['Email', 'email'],
                    'gender' => ['Gender', 'gender'],
                    'maritalstatus' => ['Marital Status', 'marital'],
                    'dateofbirth' => ['Date of Birth', 'date'],
                    'phonenumber' => ['Phone Number', 'text'],
                    'state' => ['State', 'text'],
                    'localgovernment' => ['Local Government', 'text'],
                    'localgovtplaceofbirth' => ['Local Govt. Place of Birth', 'text'],
                    'bloodgroup' => ['Blood Group', 'text'],
                    'height' => ['Height', 'text'],
                    'nextofkinname' => ['Next of Kin Name', 'text'],
                    'nextofkinphonenumber' => ['Next of Kin Phone Number', 'text'],
                    'address' => ['Address', 'textarea'],
                    'nameofvehicledocuments' => ['Name of Vehicle Documents', 'text'],
                    'vehicle_make' => ['Vehicle Make', 'text'],
                    'vehicle_model' => ['Vehicle Model', 'text'],
                    'reg_number' => ['Registration Number', 'text'],
                    'purpose' => ['Purpose', 'text'],
                    'nameondriver' => ["Name on Driver's License", 'text'],
                    'driverlicensenumber' => ["Driver's License Number", 'text'],
                    'classoflicense' => ['Class of License', 'text'],
                    'reasonfor' => ['Reason', 'textarea'],
                ],
                'files' => [
                    'passport' => 'Passport',
                    'meansofID' => 'Means of ID',
                    'proofofownership' => 'Proof of Ownership',
                    'pictureoftheVehicleLicense' => 'Picture of the Vehicle License',
                    'affidavit' => 'Affidavit',
                    'policereport' => 'Police Report',
                ],
            ],
        ];
    }

    /** Shown when a request has no process history yet (not paid / not started). */
    public const NOT_STARTED = ['key' => 'none', 'label' => 'Not started', 'badge' => 'bg-secondary-lt'];

    /**
     * Process status of each process ID, from process_histories, the same
     * status Document Process and Order Management use. The newest history
     * row wins if a process ID somehow has more than one.
     *
     * @return array<string, array{key: string, label: string, badge: string, value: string, history_id: int}>
     */
    public static function statusesFor(iterable $processIds): array
    {
        $ids = collect($processIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $result = [];
        foreach ($ids->chunk(500) as $chunk) {
            \App\Models\ProcessHistory::whereIn('process_id', $chunk->all())
                ->orderBy('id')
                ->get(['id', 'process_id', 'status'])
                ->each(function ($history) use (&$result) {
                    $status = \App\Http\Controllers\Admin\DocumentsController::STATUSES[(string) $history->status] ?? null;
                    if ($status) {
                        $result[$history->process_id] = [
                            'key' => $status['key'],
                            'label' => $status['label'],
                            'badge' => $status['badge'],
                            'value' => (string) $history->status,
                            'history_id' => $history->id,
                        ];
                    }
                });
        }

        return $result;
    }

    /** Process status of one record, or "Not started". */
    public static function statusFor($record): array
    {
        return self::statusesFor([$record->process_id])[$record->process_id] ?? self::NOT_STARTED;
    }

    public const PAYMENT_STATUSES = [
        'paid' => ['key' => 'paid', 'label' => 'Paid', 'badge' => 'bg-success-lt'],
        'pending' => ['key' => 'pending', 'label' => 'Pending', 'badge' => 'bg-warning-lt'],
    ];

    /**
     * Process IDs (from the given list) that have proof of payment: a successful
     * gateway payment, a process history (only created after a successful
     * payment) or a paid order. The payment_status columns on the service
     * tables were not kept up to date, so they can't be trusted on their own.
     */
    public static function paidProcessIds(iterable $processIds): array
    {
        $ids = collect($processIds)->filter()->unique()->values();
        $paid = [];
        foreach ($ids->chunk(500) as $chunk) {
            $chunk = $chunk->all();
            foreach (\App\Models\PaymentModel::whereIn('process_id', $chunk)->where('status', 'Successful')->pluck('process_id') as $id) {
                $paid[$id] = true;
            }
            foreach (\App\Models\ProcessHistory::whereIn('process_id', $chunk)->pluck('process_id') as $id) {
                $paid[$id] = true;
            }
            foreach (\App\Models\Order::whereIn('process_id', $chunk)->where('status', 'paid')->pluck('process_id') as $id) {
                $paid[$id] = true;
            }
        }

        return $paid;
    }

    /** Paid/Pending badge data for a record; $paidIds comes from paidProcessIds(). */
    public static function paymentStatusFor($record, ?array $paidIds = null): array
    {
        $paidIds ??= self::paidProcessIds([$record->process_id]);
        $isPaid = strtolower((string) $record->payment_status) === 'paid'
            || isset($paidIds[$record->process_id]);

        return self::PAYMENT_STATUSES[$isPaid ? 'paid' : 'pending'];
    }

    /**
     * Mark a request as paid on whichever service table holds this process ID.
     * Doesn't depend on the process type name, which differs between flows.
     */
    public static function markPaid(?string $processId): void
    {
        if (!$processId) {
            return;
        }
        foreach (self::services() as $config) {
            $model = new $config['model'];
            if (\Illuminate\Support\Facades\Schema::hasColumn($model->getTable(), 'payment_status')) {
                $config['model']::where('process_id', $processId)->update(['payment_status' => 'paid']);
            }
        }
    }

    /** The service record (driver's licence, renewal, ...) with this process ID, whatever its type. */
    public static function findByProcessId(?string $processId)
    {
        if (!$processId) {
            return null;
        }
        foreach (self::services() as $config) {
            if ($record = $config['model']::where('process_id', $processId)->first()) {
                return $record;
            }
        }

        return null;
    }

    public static function get(string $service): ?array
    {
        return self::services()[$service] ?? null;
    }

    /** Service key for a record, e.g. an OtherPermit model gives "other_permits". */
    public static function keyFor($record): ?string
    {
        foreach (self::services() as $key => $config) {
            if ($record instanceof $config['model']) {
                return $key;
            }
        }

        return null;
    }

    /** Value to show in the edit form for a field (dates as Y-m-d for the date picker). */
    public static function value($record, string $column, array $field)
    {
        $source = isset($field['relation']) ? $record->{$field['relation']} : $record;
        $value = $source?->{$column};

        if ($field[1] === 'date' && $value) {
            try {
                return \Carbon\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $value;
    }

    /**
     * Stored path of a document, from the record itself or, for older
     * Change of Ownership requests, from the linked vehicle.
     */
    public static function storedPath($record, array $config, string $column): ?string
    {
        $path = $record->{$column};
        if (!self::isRealPath($path) && !empty($config['file_fallback_relation'])) {
            $path = $record->{$config['file_fallback_relation']}?->{$column};
        }

        return self::isRealPath($path) ? $path : null;
    }

    /**
     * Find a stored document on disk. Uploads have been saved in several
     * places over time (public/documents, storage/app/public, ...), and the
     * database only keeps the relative path.
     */
    public static function locate(?string $path): ?string
    {
        if (!self::isRealPath($path)) {
            return null;
        }

        $path = ltrim($path, '/');
        $candidates = [
            public_path('documents/' . $path),
            storage_path('app/public/' . $path),
            storage_path('app/' . $path),
            public_path($path),
            public_path('storage/' . $path),
            public_path('DealerPlateNumber/' . $path),
            public_path('internationalDriverLicense/' . $path),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Empty values and bare folders like "otherPermit/" mean nothing was uploaded. */
    private static function isRealPath($path): bool
    {
        return is_string($path) && $path !== '' && !str_ends_with($path, '/');
    }
}
