<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VehiclePaperRenewal;
use App\Models\VehicleRegistration;
use App\Models\ChangeOfOwnership;
use App\Models\NewDriverLicense;
use App\Models\DriverLicenseRenewal;
use App\Models\DealerPlateNumber;
use App\Models\InternationalDriverLicense;
use App\Models\OtherPermit;
use App\Models\Admin;
use App\Support\ProcessTypeRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AdminProcessTypeController extends Controller
{
    public function documents(Request $request)
    {
        $services = [
            [
                'key' => 'vehicle_licence_renewal',
                'label' => 'Vehicle Licence Renewal',
                'model' => VehiclePaperRenewal::class,
                'view_route' => 'admin.viewVehiclePaperRenewal',
            ],
            [
                'key' => 'new_vehicle_registration',
                'label' => 'New Vehicle Registration',
                'model' => VehicleRegistration::class,
                'view_route' => 'admin.viewNewVehicleRegistration',
            ],
            [
                'key' => 'change_of_ownership',
                'label' => 'Change of Ownership',
                'model' => ChangeOfOwnership::class,
                'view_route' => 'admin.viewChangeOfOwnership',
            ],
            [
                'key' => 'new_drivers_licence',
                'label' => "New Driver's Licence",
                'model' => NewDriverLicense::class,
                'view_route' => 'admin.viewNewDriverLicense',
            ],
            [
                'key' => 'drivers_licence_renewal',
                'label' => "Driver's Licence Renewal",
                'model' => DriverLicenseRenewal::class,
                'view_route' => 'admin.viewNewDriverLicenseRenewal',
            ],
            [
                'key' => 'international_drivers_licence',
                'label' => "International Driver's Licence",
                'model' => InternationalDriverLicense::class,
                'view_route' => 'admin.viewInternationalDriverlicense',
            ],
            [
                'key' => 'last_plate_number',
                'label' => 'Last Plate Number',
                'model' => DealerPlateNumber::class,
                'view_route' => 'admin.viewplateNumber',
            ],
            [
                'key' => 'other_permits',
                'label' => 'Other Permits',
                'model' => OtherPermit::class,
                'view_route' => 'admin.viewOtherPermit',
            ],
        ];

        $documents = new Collection();
        $recordsByService = [];
        foreach ($services as $service) {
            $recordsByService[$service['key']] = $service['model']::query()->get();
        }
        $statuses = ProcessTypeRecords::statusesFor(collect($recordsByService)->collapse()->pluck('process_id'));
        $paidIds = ProcessTypeRecords::paidProcessIds(collect($recordsByService)->collapse()->pluck('process_id'));

        foreach ($services as $service) {
            $records = $recordsByService[$service['key']];

            foreach ($records as $record) {
                $fullName = trim(collect([
                    $record->firstname,
                    $record->middlename,
                    $record->lastname,
                ])->filter()->implode(' '));

                $documents->push((object) [
                    'service' => $service['key'],
                    'service_label' => $service['label'],
                    'process_id' => $record->process_id,
                    'process_type' => $record->process_type ?: $service['label'],
                    'applicant' => $record->fullname ?: ($fullName ?: null),
                    'email' => $record->user_email ?: $record->email ?: $record->emailaddress,
                    'payment' => ProcessTypeRecords::paymentStatusFor($record, $paidIds),
                    'status' => $statuses[$record->process_id] ?? ProcessTypeRecords::NOT_STARTED,
                    'amount' => $record->totalamount ?? $record->totalAmount ?? $record->amount,
                    'created_at' => $record->created_at,
                    'view_url' => route($service['view_route'], encrypt($record->id)),
                ]);
            }
        }

        $documents = $documents
            ->sortByDesc(fn ($document) => $document->created_at?->getTimestamp() ?? 0)
            ->values();

        $selectedService = $request->query('service', 'all');
        if ($selectedService !== 'all' && ! collect($services)->contains('key', $selectedService)) {
            $selectedService = 'all';
        }

        $statusOptions = ['all' => 'All Statuses', ProcessTypeRecords::NOT_STARTED['key'] => ProcessTypeRecords::NOT_STARTED['label']]
            + collect(DocumentsController::STATUSES)->mapWithKeys(fn ($st) => [$st['key'] => $st['label']])->all();
        $selectedStatus = array_key_exists($request->query('status', 'all'), $statusOptions) ? $request->query('status', 'all') : 'all';

        // Status filter first, so each service tab counts what the filter shows
        $statusFiltered = $selectedStatus === 'all'
            ? $documents
            : $documents->filter(fn ($document) => $document->status['key'] === $selectedStatus)->values();
        $serviceCounts = ['all' => $statusFiltered->count()];
        foreach ($services as $service) {
            $serviceCounts[$service['key']] = $statusFiltered->where('service', $service['key'])->count();
        }
        $filtered = $selectedService === 'all'
            ? $statusFiltered
            : $statusFiltered->where('service', $selectedService)->values();

        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $documents = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        return view('admin.pages.processType.documents', compact('documents', 'services', 'selectedService', 'statusOptions', 'selectedStatus', 'serviceCounts'));
    }

    public function processVehiclePaperRenewal(){
        return redirect()->route('admin.processtype.index', ['service' => 'vehicle_licence_renewal']);
    }

    public function viewVehiclePaperRenewal($id){
        $items = VehiclePaperRenewal::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.viewVehiclePaperRenewal', compact('items'));
    }

    public function processNewVehicleRegistration(){
        return redirect()->route('admin.processtype.index', ['service' => 'new_vehicle_registration']);
    }

    public function viewNewVehicleRegistration($id){
        $items = VehicleRegistration::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.viewNewVehicleRegistration', compact('items'));
    }

    public function processChangeOfOwnership(){ 
        return redirect()->route('admin.processtype.index', ['service' => 'change_of_ownership']);
    } 

    public function viewChangeOfOwnership($id){
        $items = ChangeOfOwnership::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.changeOfOwnership.viewChangeOfOwnership', compact('items'));
    }

    public function downloadChangeOfOwnershipLicensePaper($id)
    {
        return $this->sendDocument('change_of_ownership', $id, 'vehiclelicensepapers');
    }

    public function downloadChangeOfOwnershipProof($id)
    {
        return $this->sendDocument('change_of_ownership', $id, 'proofofownership');
    }

    public function downloadChangeOfOwnershipAgreement($id)
    {
        return $this->sendDocument('change_of_ownership', $id, 'agreement');
    }

    public function downloadChangeOfOwnershipMeansOfId($id)
    {
        return $this->sendDocument('change_of_ownership', $id, 'meansofid');
    }

    public function processNewDriverlicense(){
        return redirect()->route('admin.processtype.index', ['service' => 'new_drivers_licence']);
    }

    public function viewNewDriverLicense($id){
        $items = NewDriverLicense::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.newDriverLicense.viewNewDriverLicense',compact('items'));
    }

    public function downloadnewDriverlicensedocument($id)
    {
      $item = NewDriverLicense::findOrFail($id);
      $filePath = $item->document;

      if (empty($filePath)) {
         return redirect()->back()->with('error', 'No document uploaded for this record.');
      }

      $filename = storage_path("app/{$filePath}");
      
      if (file_exists($filename)) {
         return response()->download($filename);
      } else {
         // Handle the case where the file does not exist.
         return redirect()->back()->with('error', 'File not found.');
      }
    }

    public function processNewDriverlicenseRenewal(){
        return redirect()->route('admin.processtype.index', ['service' => 'drivers_licence_renewal']);
    }

    public function viewNewDriverLicenseRenewal($id){
        $items = DriverLicenseRenewal::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.viewNewDriverLicenseRenewal',compact('items'));
    }

    public function downloadnewDriverlicenseRenewaldocument($id)
    {
        return $this->sendDocument('drivers_licence_renewal', $id, 'document');
    }

    public function processInternationalDriverLicense(){
        return redirect()->route('admin.processtype.index', ['service' => 'international_drivers_licence']);
    }

    public function viewInternationalDriverLicense($id){
        $items = InternationalDriverLicense::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.internationalDriverLicense.viewInternationalDriverLicense',compact('items'));
    }

    public function downloadInternationalDriverLicensePassPort($id)
    {
        return $this->sendDocument('international_drivers_licence', $id, 'passport');
    }
    
    public function processDealerPlateNumber(){
        return redirect()->route('admin.processtype.index', ['service' => 'last_plate_number']);
    }

    public function viewDealerPlateNumber($id){
        $items = DealerPlateNumber::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.dealerPlateNumber.viewDealerPlateNumber',compact('items'));
    }

    public function downloadPlateNumberPassPort($id)
    {
        return $this->sendDocument('last_plate_number', $id, 'passport');
    }

    public function downloadPlateNumberCertificate($id)
    {
        return $this->sendDocument('last_plate_number', $id, 'caccertificate');
    }

    public function downloadPlateNumberCompanyLetterhead($id)
    {
        return $this->sendDocument('last_plate_number', $id, 'companyletterhead');
    }

    public function processOtherPermit(){
        return redirect()->route('admin.processtype.index', ['service' => 'other_permits']);
    }

    public function viewOtherPermit($id){
        $items = OtherPermit::find(decrypt($id));
        if (!$items) {
           return view('admin.404');
        }
        return view('admin.pages.processType.otherPermit.viewOtherPermit',compact('items'));
    }

    /**
     * Save a super admin's edits to a Process Type record. Only the fields
     * listed in ProcessTypeRecords can change; amounts, payment status and
     * IDs stay as they are.
     */
    public function updateRecord(Request $request, string $service, $id)
    {
        $admin = auth()->guard('admin')->user();
        abort_unless($admin && $admin->isSuperAdmin(), 403, 'Only super admins can edit process records.');

        $config = ProcessTypeRecords::get($service);
        abort_unless($config, 404);
        $record = $config['model']::findOrFail($this->decodeId($id));

        $rules = [];
        foreach ($config['fields'] as $column => $field) {
            $current = ProcessTypeRecords::value($record, $column, $field);
            $rules[$column] = match ($field[1]) {
                'email' => ['nullable', 'email', 'max:255'],
                'date' => ['nullable', 'date'],
                'textarea' => ['nullable', 'string', 'max:2000'],
                // Keep accepting an older value that isn't in today's list
                'gender' => ['nullable', Rule::in(array_filter([...ProcessTypeRecords::GENDERS, $current]))],
                'marital' => ['nullable', Rule::in(array_filter([...ProcessTypeRecords::MARITAL_STATUSES, $current]))],
                default => ['nullable', 'string', 'max:255'],
            };
        }
        foreach ($config['files'] as $column => $label) {
            $rules['file_' . $column] = ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf,doc,docx', 'max:5120'];
        }
        $attributes = collect($config['fields'])->mapWithKeys(fn ($f, $c) => [$c => $f[0]])
            ->merge(collect($config['files'])->mapWithKeys(fn ($l, $c) => ['file_' . $c => $l]))->all();
        $data = $request->validate($rules, [], $attributes);

        $stored = [];
        try {
            DB::transaction(function () use ($config, $record, $data, $request, $admin, $service, &$stored) {
                $own = [];
                $related = [];
                foreach ($config['fields'] as $column => $field) {
                    $value = $data[$column] ?? null;
                    $value = is_string($value) ? trim($value) : $value;
                    if (isset($field['relation'])) {
                        $related[$field['relation']][$column] = $value;
                    } else {
                        $own[$column] = $value;
                    }
                }

                // A new upload replaces the document; leaving it empty keeps the old one
                foreach ($config['files'] as $column => $label) {
                    $file = $request->file('file_' . $column);
                    if (!$file) {
                        continue;
                    }
                    $dir = 'processType/' . $service;
                    $name = time() . '_' . $column . '.' . strtolower($file->getClientOriginalExtension());
                    $file->move(public_path('documents/' . $dir), $name);
                    $stored[] = public_path('documents/' . $dir . '/' . $name);
                    $own[$column] = $dir . '/' . $name;
                }

                foreach ($related as $relation => $values) {
                    $record->{$relation}?->forceFill($values)->save();
                }

                $record->forceFill($own + [
                    'last_edited_by' => $admin->id,
                    'last_edited_at' => now(),
                ])->save();
            });
        } catch (\Throwable $e) {
            foreach ($stored as $file) {
                @unlink($file);
            }
            Log::error("Process record {$service} #{$record->id} edit failed: {$e->getMessage()}");

            return back()->withInput()->with('error', 'The changes could not be saved. Please try again.');
        }

        return back()->with('success', 'Changes saved.');
    }

    /** Download one of a Process Type record's documents. */
    public function downloadRecordFile(string $service, $id, string $field)
    {
        return $this->sendDocument($service, $id, $field);
    }

    private function sendDocument(string $service, $id, string $field)
    {
        $config = ProcessTypeRecords::get($service);
        abort_unless($config && isset($config['files'][$field]), 404);
        $record = $config['model']::findOrFail($this->decodeId($id));

        $path = ProcessTypeRecords::storedPath($record, $config, $field);
        if (!$path) {
            return redirect()->back()->with('error', 'No document uploaded for this record.');
        }

        $file = ProcessTypeRecords::locate($path);
        if (!$file) {
            return redirect()->back()->with('error', 'The uploaded ' . $config['files'][$field] . ' file could not be found.');
        }

        return response()->download($file);
    }

    /** Detail pages use encrypted IDs; the older download links used plain ones. */
    private function decodeId($id)
    {
        if (ctype_digit((string) $id)) {
            return (int) $id;
        }
        try {
            return decrypt($id);
        } catch (\Throwable $e) {
            abort(404);
        }
    }

    /** "Last edited by ..." line for a record, or null if it was never edited. */
    public static function lastEditedLabel($record): ?string
    {
        if (empty($record->last_edited_at)) {
            return null;
        }
        $name = Admin::find($record->last_edited_by)?->name ?? 'an admin';

        return 'Last edited by ' . $name . ' on '
            . \Carbon\Carbon::parse($record->last_edited_at)->timezone(config('app.display_timezone'))->format('M j, Y g:i A');
    }
}
