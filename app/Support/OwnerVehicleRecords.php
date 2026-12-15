<?php

namespace App\Support;

use App\Models\AddVehicleOwnership;
use App\Models\AddVehicleRegistration;
use App\Models\AddVehicleRenewal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Pre-fills the admin Add Vehicle forms (renewal, registration, change of ownership) from what is
 * already on record for an owner: their account, and the vehicles they have under any of the three
 * services. Values are translated into each form's own input names.
 *
 * Documents are never sent as files; the form shows them as "on file" and, on save, reuse() returns
 * the stored paths for documents that were not uploaded again. Stored paths include their folder
 * (e.g. "vehiclerenewals/x.pdf") and every download route reads public/documents/<path>, so a
 * document can be reused across services.
 */
class OwnerVehicleRecords
{
    /** Source tables: model, owner-email column, and stored column for each common key. */
    private const SOURCES = [
        'renewal' => [
            'label' => 'Renewal',
            'model' => AddVehicleRenewal::class,
            'email' => 'owneremail',
            'fields' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'year0fmake',
                'plate' => 'platenumber', 'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor',
                'paper_name' => 'vehiclename', 'document_name_type' => 'vehicledocumentname',
                'vehicle_address' => 'registeredaddressofvehicle', 'phone' => 'ownersphonenumber', 'name' => 'ownerfullname',
                'exp_license' => 'vehiclelicenseexpiry', 'exp_insurance' => 'insuranceexpiry', 'exp_roadworthiness' => 'roadworthinessexpiry',
                'exp_hackney' => 'hackneypermitexpiry', 'exp_state_carriage' => 'statecarriagepermitexpiry',
                'exp_midyear' => 'hackneydutypermitexpiry', 'exp_lg' => 'localgovernmentpermitexpiry',
            ],
            // key => [column, preview route]
            'documents' => [
                'license_papers' => ['vehiclelicensepapers', 'vehicle.license.papers.download'],
                'insurance_papers' => ['insurancepapers', 'vehicle.insurance.papers.download'],
                'roadworthiness_papers' => ['roadworthinesspapers', 'vehicle.roadworthiness.download'],
                'hackney_permit' => ['hackneypermitpaper', 'vehicle.hackney.permit.download'],
                'state_carriage_permit' => ['statecarriagepermit', 'vehicle.state.carriage.permit.download'],
                'midyear_permit' => ['midyearpermit', 'vehicle.midyear.permit.download'],
                'lg_permit' => ['localgovernmentpermit', 'vehicle.local.government.permit.download'],
                'means_of_id' => ['meansofid', 'vehicle.means.of.id.download'],
            ],
        ],
        'registration' => [
            'label' => 'Registration',
            'model' => AddVehicleRegistration::class,
            'email' => 'owneremail',
            'fields' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'year_of_make',
                'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor', 'name' => 'ownerfullname',
                'applicant_name' => 'applicantfullname', 'nin' => 'applicantNIN', 'address' => 'residentialaddress',
                'phone' => 'phonenumber', 'email' => 'emailaddress', 'gender' => 'gender', 'occupation' => 'occupation',
                'dob' => 'dateofbirth', 'marital_status' => 'maritalstatus', 'state' => 'state',
            ],
            'documents' => [
                'custom_papers' => ['custompapers', 'vehicle.registration.custom.paper.download'],
                'means_of_id' => ['meansofid', 'vehicle.registration.means.of.id.download'],
            ],
        ],
        'ownership' => [
            'label' => 'Change of Ownership',
            'model' => AddVehicleOwnership::class,
            'email' => 'ownersemail',
            'fields' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'yearofmake',
                'plate' => 'platenumber', 'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor',
                'paper_name' => 'vehiclepapername', 'document_name_type' => 'vehicledocumentname',
                'vehicle_address' => 'registeredaddressofvehicle', 'name' => 'ownerfullname', 'nin' => 'ownersNIN',
                'address' => 'address', 'phone' => 'phonenumber', 'email' => 'emailaddress', 'gender' => 'gender',
                'occupation' => 'occupation',
                'exp_license' => 'vehiclelicenseexpiry', 'exp_insurance' => 'insuranceexpiry', 'exp_roadworthiness' => 'roadworthinessexpiry',
                'exp_hackney' => 'hackneypermitexpiry', 'exp_state_carriage' => 'statecarriagepermitexpiry',
                'exp_midyear' => 'midyearpermit', 'exp_lg' => 'localgovernmentpermitexpiry',
            ],
            'documents' => [
                'license_papers' => ['vehiclelicensepapers', 'changeOfOwnership.vehicle.license.download'],
                'proof_of_ownership' => ['proofofownership', 'changeOfOwnership.proof.download'],
                'agreement' => ['agreement', 'changeOfOwnership.agreements.download'],
                'means_of_id' => ['meansofid', 'changeOfOwnership.means.of.id.download'],
            ],
        ],
    ];

    /** Each form's input names for the common keys, split into owner (person) and vehicle fields. */
    private const FORMS = [
        'renewal' => [
            'owner' => [
                'name' => 'ownerfullname', 'phone' => 'ownersphonenumber', 'email' => 'emailAddress',
                'address' => 'registeredaddressofvehicle',
            ],
            'vehicle' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'year_of_make',
                'plate' => 'platenumber', 'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor',
                'paper_name' => 'vehiclename', 'document_name_type' => 'vehicledocumentname',
                'vehicle_address' => 'registeredaddressofvehicle',
                'exp_license' => 'vehiclelicenseexpiry', 'exp_insurance' => 'insuranceexpiry', 'exp_roadworthiness' => 'roadworthinessexpiry',
                'exp_hackney' => 'hackneypermitexpiry', 'exp_state_carriage' => 'statecarriagepermitexpiry',
                'exp_midyear' => 'hackneydutypermitexpiry', 'exp_lg' => 'localgovernmentpermitexpiry',
            ],
            'documents' => [
                'license_papers' => 'vehiclelicensepapers', 'insurance_papers' => 'insurancepapers',
                'roadworthiness_papers' => 'roadworthinesspapers', 'hackney_permit' => 'hackneypermitpaper',
                'state_carriage_permit' => 'statecarriagepermit', 'midyear_permit' => 'midyearpermit',
                'lg_permit' => 'localgovernmentpermit', 'means_of_id' => 'meansofid',
            ],
        ],
        'registration' => [
            'owner' => [
                'name' => 'ownerfullname', 'applicant_name' => 'applicantfullname', 'nin' => 'applicantNIN',
                'address' => 'residentialaddress', 'phone' => 'phonenumber', 'email' => 'emailaddress', 'gender' => 'gender',
                'occupation' => 'occupation', 'dob' => 'dateofbirth', 'marital_status' => 'maritalstatus', 'state' => 'state',
            ],
            'vehicle' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'year_of_make',
                'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor',
            ],
            'documents' => ['custom_papers' => 'custompapers', 'means_of_id' => 'meansofid'],
        ],
        'ownership' => [
            'owner' => [
                'name' => 'ownersfullname', 'new_owner_name' => 'ownerfullname', 'nin' => 'ownerNIN',
                'address' => 'address', 'phone' => 'phonenumber',
                'email' => 'emailaddress', 'gender' => 'gender', 'occupation' => 'occupation',
            ],
            'vehicle' => [
                'category' => 'category', 'make' => 'vehiclemake', 'model' => 'vehiclemodel', 'year' => 'year_of_make',
                'plate' => 'platenumber', 'chassis' => 'chassisnumber', 'engine' => 'enginenumber', 'color' => 'vehiclecolor',
                'paper_name' => 'vehiclepaper', 'document_name_type' => 'vehicledocumentname',
                'vehicle_address' => 'registeredaddressofvehicle',
                'exp_license' => 'vehiclelicenseexpiry', 'exp_insurance' => 'insuranceexpiry', 'exp_roadworthiness' => 'roadworthinessexpiry',
                'exp_hackney' => 'hackneypermitexpiry', 'exp_state_carriage' => 'statecarriagepermitexpiry',
                'exp_midyear' => 'midyearpermit', 'exp_lg' => 'localgovernmentpermitexpiry',
            ],
            'documents' => [
                'license_papers' => 'vehiclelicensepapers', 'proof_of_ownership' => 'proofofownership',
                'agreement' => 'agreement', 'means_of_id' => 'meansofid',
            ],
        ],
    ];

    /** Documents that belong to the person rather than a vehicle: offered whichever vehicle is chosen. */
    private const OWNER_DOCUMENTS = ['means_of_id'];

    public static function forms(): array
    {
        return array_keys(self::FORMS);
    }

    /** Names of the file inputs on a form. */
    public static function documentInputs(string $form): array
    {
        return array_values(self::FORMS[$form]['documents']);
    }

    /**
     * Everything the form needs, or null if there is no account with this email.
     *   owner:    ['fields' => [input => value], 'documents' => [input => preview url]]
     *   vehicles: [['key' => 'renewal:12', 'label' => ..., 'fields' => [...], 'documents' => [...]], ...] newest first
     */
    public static function forForm(string $email, string $form): ?array
    {
        $user = User::where('email', $email)->first();
        if (!$user) {
            return null;
        }

        $records = self::records($email);
        $map = self::FORMS[$form];

        // Owner details: the account first, then the newest record that has each value.
        $account = [
            'name' => $user->fullname, 'applicant_name' => $user->fullname, 'new_owner_name' => $user->fullname,
            'phone' => $user->phone,
            'email' => $user->email, 'address' => $user->address, 'gender' => $user->gender, 'state' => $user->state,
        ];
        $ownerFields = [];
        foreach ($map['owner'] as $key => $input) {
            $value = $account[$key] ?? null;
            if (self::blank($value)) {
                $value = $records->map(fn ($r) => $r['values'][$key] ?? null)->first(fn ($v) => !self::blank($v));
            }
            $ownerFields[$input] = $value;
        }

        $ownerDocs = self::ownerDocuments($records, $form);

        $vehicles = $records
            ->unique(fn ($r) => self::vehicleIdentity($r))
            ->values()
            ->map(function ($r) use ($map, $form, $ownerDocs) {
                $fields = [];
                foreach ($map['vehicle'] as $key => $input) {
                    $fields[$input] = $r['values'][$key] ?? null;
                }
                $documents = array_map(fn ($d) => $d['url'], $ownerDocs);
                foreach (self::vehicleDocuments($r, $form) as $input => $doc) {
                    $documents[$input] = $doc['url'];
                }

                return [
                    'key' => $r['key'],
                    'label' => self::label($r),
                    'fields' => $fields,
                    'documents' => $documents,
                ];
            });

        return [
            'owner' => [
                'fields' => $ownerFields,
                'documents' => array_map(fn ($d) => $d['url'], $ownerDocs),
            ],
            'vehicles' => $vehicles->all(),
        ];
    }

    /**
     * Stored paths to reuse on save, [input => path], for the form's documents that can be taken
     * from the chosen vehicle ($copyFrom like "renewal:12", or null) or, for the owner's own
     * documents, from their newest record. Only this owner's records are considered.
     */
    public static function reuse(string $email, string $form, ?string $copyFrom): array
    {
        $records = self::records($email);
        $paths = array_map(fn ($d) => $d['path'], self::ownerDocuments($records, $form));

        if ($copyFrom && ($source = $records->firstWhere('key', $copyFrom))) {
            foreach (self::vehicleDocuments($source, $form) as $input => $doc) {
                $paths[$input] = $doc['path'];
            }
        }

        return $paths;
    }

    /** A stored path that points at a real file; empty placeholders like "vehiclerenewals/" are not. */
    public static function storedDocument(?string $path): ?string
    {
        if (self::blank($path) || !str_contains(trim($path, '/'), '/') || !is_file(public_path('documents/' . $path))) {
            return null;
        }
        return $path;
    }

    /** The owner's records from all three services, newest first, as plain arrays. */
    private static function records(string $email): Collection
    {
        $all = collect();
        foreach (self::SOURCES as $service => $source) {
            $rows = $source['model']::where($source['email'], $email)->get();
            foreach ($rows as $row) {
                $values = [];
                foreach ($source['fields'] as $key => $column) {
                    $values[$key] = $row->{$column};
                }
                $all->push([
                    'key' => "{$service}:{$row->id}",
                    'service' => $service,
                    'row' => $row,
                    'values' => $values,
                    'created_at' => $row->created_at,
                ]);
            }
        }

        return $all->sortByDesc(fn ($r) => optional($r['created_at'])->timestamp ?? 0)->values();
    }

    /** Documents on a record that the target form has a file input for (vehicle documents only). */
    private static function vehicleDocuments(array $record, string $form): array
    {
        $out = [];
        foreach (self::SOURCES[$record['service']]['documents'] as $key => [$column, $route]) {
            $input = self::FORMS[$form]['documents'][$key] ?? null;
            if (!$input || in_array($key, self::OWNER_DOCUMENTS, true)) {
                continue;
            }
            if ($path = self::storedDocument($record['row']->{$column})) {
                $out[$input] = ['path' => $path, 'url' => route($route, ['id' => encrypt($record['row']->id)])];
            }
        }
        return $out;
    }

    /** The owner's own documents (e.g. means of ID), from their newest record that has each one. */
    private static function ownerDocuments(Collection $records, string $form): array
    {
        $out = [];
        foreach (self::OWNER_DOCUMENTS as $key) {
            $input = self::FORMS[$form]['documents'][$key] ?? null;
            if (!$input) {
                continue;
            }
            foreach ($records as $record) {
                [$column, $route] = self::SOURCES[$record['service']]['documents'][$key] ?? [null, null];
                if ($column && ($path = self::storedDocument($record['row']->{$column}))) {
                    $out[$input] = ['path' => $path, 'url' => route($route, ['id' => encrypt($record['row']->id)])];
                    break;
                }
            }
        }
        return $out;
    }

    /** Same vehicle across records: by plate, else chassis, else the record itself. */
    private static function vehicleIdentity(array $r): string
    {
        foreach (['plate', 'chassis'] as $key) {
            $v = strtoupper(preg_replace('/\s+/', '', (string) ($r['values'][$key] ?? '')));
            if ($v !== '') {
                return "{$key}:{$v}";
            }
        }
        return $r['key'];
    }

    private static function label(array $r): string
    {
        $v = $r['values'];
        if (!self::blank($v['plate'] ?? null)) {
            $id = $v['plate'];
        } elseif (!self::blank($v['chassis'] ?? null)) {
            $id = 'Chassis ' . $v['chassis'];
        } else {
            $id = 'No plate yet';
        }
        $car = trim(implode(' ', array_filter([$v['make'] ?? null, $v['model'] ?? null])));
        $year = !self::blank($v['year'] ?? null) ? " ({$v['year']})" : '';
        $when = optional($r['created_at'])->format('M j, Y');

        return trim("{$id} - {$car}{$year}") . ' · ' . self::SOURCES[$r['service']]['label'] . ($when ? ", added {$when}" : '');
    }

    private static function blank($value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
}
