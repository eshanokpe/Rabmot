<?php

namespace App\Http\Controllers\User\AddVehicle;
use Carbon\Carbon;
use Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\State;
use App\Models\AddVehicleRenewal;
use App\Models\VehicleType;
use App\Models\VehicleRenewalPrice;
use App\Models\VehiclePaperRenewal;
use Cart; 
use App\Http\Requests\AddVehicleRenewalRequest;
use App\Services\AddVehicleRenewalService;

class AddVehicleRenewalController extends Controller
{
    protected $vehicleRenewalService;

    public function __construct(AddVehicleRenewalService $addVehicleRenewalService)
    {
        $this->addVehicleRenewalService = $addVehicleRenewalService;
    }

    public function index()
    {
        $vehicleList = VehicleType::all();
        return view('user.pages.addVehicle.addVehicleRenewal', compact('vehicleList'));
    }

    public function postAddVehicleRenewal(Request $request){
        // Only the Means of ID is required; the other papers and expiry dates are optional.
        $document = 'nullable|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5024';
        $request->validate([
            'meansofid' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5024',
            'vehiclelicensepapers' => $document,
            'insurancepapers' => $document,
            'roadworthinesspapers' => $document,
            'hackneypermitpaper' => $document,
            'proofofownership' => $document,
            'policecrm' => $document,
            'vehiclelicenseexpiry' => 'nullable|date',
            'insuranceexpiry' => 'nullable|date',
            'roadworthinessexpiry' => 'nullable|date',
            'hackneypermitexpiry' => 'nullable|date',
            'statecarriagepermitexpiry' => 'nullable|date',
            'hackneydutypermitexpiry' => 'nullable|date',
            'localgovernmentpermitexpiry' => 'nullable|date',
        ], [
            'meansofid.required' => 'The Means of ID is required.',
            'meansofid.mimes' => 'Please upload the Means of ID as an image, PDF or Word document.',
            'mimes' => 'Please upload an image, PDF or Word document.',
            'max' => 'Each file must be 5MB or smaller.',
        ]);

        try{
            // Handle file uploads
            $vhdocument = $this->addVehicleRenewalService->handleFileUpload($request, 'vehiclelicensepapers', 'documents/vehiclerenewals');
            $ipdocument = $this->addVehicleRenewalService->handleFileUpload($request, 'insurancepapers', 'documents/vehiclerenewals');
            $rwpdocument = $this->addVehicleRenewalService->handleFileUpload($request, 'roadworthinesspapers', 'documents/vehiclerenewals');
            $hackneypermitpaper = $this->addVehicleRenewalService->handleFileUpload($request, 'hackneypermitpaper', 'documents/vehiclerenewals');
            $proofofownership = $this->addVehicleRenewalService->handleFileUpload($request, 'proofofownership', 'documents/vehiclerenewals');
            $policecrm = $this->addVehicleRenewalService->handleFileUpload($request, 'policecrm', 'documents/vehiclerenewals');
            $moiddocument = $this->addVehicleRenewalService->handleFileUpload($request, 'meansofid', 'documents/vehiclerenewals');
           
            // Save the data
            $vehiclerenewal = new AddVehicleRenewal();
            $vehiclerenewal->fill($request->all());
            $vehiclerenewal->user_id = Auth::user()->id;
            $vehiclerenewal->userType = 'user';
            $vehiclerenewal->user_email= Auth::user()->email;
            // Papers that weren't uploaded stay empty (not 'vehiclerenewals/')
            $stored = fn ($file) => $file ? 'vehiclerenewals/'.$file : null;
            $vehiclerenewal->vehiclelicensepapers = $stored($vhdocument);
            $vehiclerenewal->insurancepapers = $stored($ipdocument);
            $vehiclerenewal->roadworthinesspapers = $stored($rwpdocument);
            $vehiclerenewal->hackneypermitpaper = $stored($hackneypermitpaper);
            $vehiclerenewal->proofofownership = $stored($proofofownership);
            $vehiclerenewal->policecrm = $stored($policecrm);
            $vehiclerenewal->meansofid = $stored($moiddocument);
            $vehiclerenewal->save();
            \Log::info('Submited successfully.');
            return redirect()->route('home.vehicleRenewalPaper')->withSuccess('New Vehicle Renewal has been successfully created.');
        
        } catch (\Exception $e) {
             \Log::error('Error occurred while saving Vehicle Renewal data: ' . $e->getMessage());
             return redirect()->back()->withError('Something went wrong in saving Vehicle Renewal data.');
        }
    }

    public function editVehiclePaperRenewal($encryptedId){ 
        $vehicleId = AddVehicleRenewal::find(decrypt($encryptedId));
        if (!$vehicleId) {
            return redirect()->back()->withError('Vehicle not found.');
        }
        $id = Auth::user()->id;
        $vehicleList = VehicleType::all();
        return view('user.pages.addVehicle.editAddVehicleRenewal',compact('vehicleId','vehicleList'));
    }

    public function updateVehiclePaperRenewal(Request $request, $id){
        $record = AddVehicleRenewal::find($id);
        if(!$record){
            return redirect()->back()->with('error', 'Record not found.');
        }
        $record->update($request->all()); 
        return redirect()->route('home')->with('success', 'Record updated successfully');
    }

    public function deleteVehiclePaperRenewal($encryptedId){ 
        $vehicleId = AddVehicleRenewal::find(decrypt($encryptedId));
        if(!$vehicleId){
            return redirect()->back()->with('error','Record not found.');
        }
        $vehicleId->delete();
        return redirect()->route('home')->with('success', 'Vehicle deleted successfully');
    }

    public function  vehicleRenewalPaper(){ 
       
        return view('user.pages.process.vehicleRenewalPaper');
    }

    // VehicleRenewalController.php
    public function getUserAddVehiclesRenewal()
    {
        $user = Auth::user();
        $id = $user->id;
        $states = State::all();
        $vehicleCount = AddVehicleRenewal::where('user_id', $id)->count();
        $vehicleList = AddVehicleRenewal::where('user_id', $id)->get();
       

        return response()->json([
            'vehicleCount' => $vehicleCount,
            'vehicleList' => $vehicleList,
            'stateList' => $states
        ]);
    } 

    public function handleStateSelection(Request $request)
    {
        $userId = Auth::id();
        $stateId = $request->input('stateId');
        $addVehiclerenewal = AddVehicleRenewal::where('user_id', $userId)->get();

        $vehicleCategories = $addVehiclerenewal->pluck('category')->unique();
        $stateVehicleList = collect();
        foreach ($vehicleCategories as $category) { 
            $results = VehicleRenewalPrice::with(['vehicleType', 'stateInfo'])
                ->where('state_id', $stateId)
                ->where('vehicleType_id', $category)
                ->get();
            
            $stateVehicleList = $stateVehicleList->merge($results); 
        }

        return response()->json([
            'success' => true,
            'message' => 'State ID received successfully',
            'stateId' => $stateId,
            'addVehiclerenewal' => $addVehiclerenewal,
            'vehicleCategories' => $vehicleCategories,
            'stateVehicleList' => $stateVehicleList,

        ]);
    }

    public function handleVehicleCategoryIdSelection(Request $request){
        $userId = Auth::id();
        $userEmail = Auth::user()->email;
        $vehicleCategoryId = $request->input('vehicleCategoryId');
        $stateId = $request->input('stateId');

        $vehicleList = AddVehicleRenewal::where('user_id', $userId)
                                            ->where('category', $vehicleCategoryId)
                                            ->where('user_email', $userEmail)
                                            ->get();

                      
        return response()->json([
            'success' => true,
            'message' => 'Vehicle ID received successfully',
            'vehicleList' => $vehicleList,
           
        ]);
    }

    public function handleAddVehicleValueSelection(Request $request){
        $userId = Auth::id();
        $userEmail = Auth::user()->email;
        $vehicleCategoryId = $request->input('vehicleCategoryId');
        $stateId = $request->input('stateId');
        $addVehicleValue = $request->input('addVehicleValue');

        $vehicleRenewalPrice = VehicleRenewalPrice::with(['vehicleType', 'stateInfo'])
                                            ->where('state_id', $stateId)
                                            ->where('vehicleType_id', $vehicleCategoryId)
                                            ->first(); // Changed to `first()` to get a single record
                      
        return response()->json([
            'success' => true,
            'message' => 'Vehicle Renewal successfully',
            'vehicleLicenseCost' => $vehicleRenewalPrice->vehicle_license,
            'roadWorthinessCost' => $vehicleRenewalPrice->road_worthiness,
            'thirdPartyInsuranceCost' => $vehicleRenewalPrice->third_party_insurance,
            'proofOfOwnershipCost' => $vehicleRenewalPrice->proof_of_ownership,
            'hackneyPermitCost' => $vehicleRenewalPrice->hackney_permit,
            'vehicleInspectionPickanddropCost' => $vehicleRenewalPrice->vehicle_inspection_pickanddrop,
            'policeCmrisCost' => $vehicleRenewalPrice->police_cmris,
        ]);
    }

    public function handlePostVehicleRenewal(Request $request){
        try{
            $userId = Auth::id();
            $userEmail = Auth::user()->email;
            $userType = $request->input('userType');
            $stateId = $request->input('stateId');
            $vehicleCategoryId = $request->input('vehicleCategoryId');
            $addVehicleRenewal = $request->input('addVehicleRenewal');
            $vehicleLicenseTotal = $request->input('vehicleLicenseTotal');
            $roadWorthinessTotal = $request->input('roadWorthinessTotal');
            $thirdPartyInsuranceTotal = $request->input('thirdPartyInsuranceTotal');
            $proofOfOwnershipTotal = $request->input('proofOfOwnershipTotal');
            $hackneyPermitTotal = $request->input('hackneyPermitTotal');
            $vehicleInspectionPickanddropTotal = $request->input('vehicleInspectionPickanddropTotal');
            $policeCMRISTotal = $request->input('policeCMRISTotal');
            $totalAmount = $request->input('totalAmount');

            $randomNumber = mt_rand(100000, 999999);
            $processId = 'PROVPR' . $randomNumber;

            $vehicleitem = VehicleType::where('id', $vehicleCategoryId)->first();
            $vehicleType = $vehicleitem->name;

            // Save the data
            VehiclePaperRenewal::create([ 
                'user_id' => $userId,
                'user_email' => $userEmail,
                'ownerEmail' => '',
                'userType' => $userType,
                'process_id' => $processId,
                'process_type' => 'Vehicle Paper Renewal',
                'vehicleCategory' => $vehicleCategoryId,
                'vehicleType' => $vehicleType,
                'vehicleLicense' => $vehicleLicenseTotal,
                'roadWorthiness' => $roadWorthinessTotal,
                'proofOfOwnership' => $proofOfOwnershipTotal,
                'thirdPartyInsurance' => $thirdPartyInsuranceTotal,
                'hackneyPermit' => $hackneyPermitTotal,
                'policeCMRIS' => $policeCMRISTotal,
                'vehicleInspectionPickanddrop' => $vehicleInspectionPickanddropTotal,
                'payment_status' => 'pending',
                'totalamount' => $totalAmount,
            ]);

            $users = VehiclePaperRenewal::where('process_id', $processId)->first();
        
            $vehicleitem = VehicleType::where('id', $userId)->first();
            Cart::add([
                'id' => $users->id,
                'name' => $users->process_type,
                'price' => $users->totalamount,
                'qty' => 1, 
                'options' => array(
                    'process_id' => $users->process_id,
                    'process_type' => $users->process_type,
                    'process_detials' => $users->name,
                )
            ])->associate('App\Models\VehiclePaperRenewal');
            
            return response()->json([
                'success' => true,
                'message' => 'Post VehicleRenewal',
                'vehicleType' => $vehicleType,
                'processId' => $processId,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => true,
                'Exception' => $e,
            ]);
        }
    }

        

    



 
}
