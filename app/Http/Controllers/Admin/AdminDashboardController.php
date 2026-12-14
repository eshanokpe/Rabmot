<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Auth;
use Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use App\Models\ProcessHistory;
use App\Models\Agent;
use App\Models\User;
use App\Models\FAQs;
use App\Models\ContactMessage;
use App\Models\AddVehicleRenewal;
use App\Models\WalletPayment;
use App\Models\VehiclePaperRenewal;
use App\Models\VehicleRegistration;
use App\Models\ChangeofOwnershipPrice;
use App\Models\NewDriverLicense;
use App\Models\DriverLicenseRenewal;
use App\Models\InternationalDriverLicense;
use App\Models\DealerPlateNumber;
use App\Models\OtherPermit;
use App\Models\PaymentModel;
use App\Services\DocumentExpiryService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdminDashboardController extends Controller
{
    public function index()
    { 
        $user = Auth::guard('admin')->user();
        $userId = $user->id;
        $userEmail = $user->email;
        $userDetails = User::where('id', $user->id)->first();

        // --------------------------
        // 📊 NEW TOP STATS
        // --------------------------
        // Each figure is compared with the same stretch of the previous period
        // (today so far vs yesterday up to this time; month to date vs the same
        // days last month), so the percentages are fair at any time of day/month.
        $now = Carbon::now();
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        $thisMonth = $now->copy()->startOfMonth();
        $lastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $sameTimeLastMonth = $now->copy()->subMonthNoOverflow();

        // Total Orders Today vs Yesterday
        $ordersToday = ProcessHistory::whereBetween('created_at', [$today, $now])->count();
        $ordersYesterday = ProcessHistory::whereBetween('created_at', [$yesterday, $now->copy()->subDay()])->count();
        $ordersTodayDelta = $this->percentChange($ordersToday, $ordersYesterday);

        // Total Orders This Month vs Last Month
        $ordersThisMonth = ProcessHistory::whereBetween('created_at', [$thisMonth, $now])->count();
        $ordersLastMonth = ProcessHistory::whereBetween('created_at', [$lastMonth, $sameTimeLastMonth])->count();
        $ordersMonthDelta = $this->percentChange($ordersThisMonth, $ordersLastMonth);

        // Revenue This Month
        $revenueThisMonth = PaymentModel::where('status', 'Successful')
            ->whereBetween('created_at', [$thisMonth, $now])
            ->sum('amount');
        $revenueLastMonth = PaymentModel::where('status', 'Successful')
            ->whereBetween('created_at', [$lastMonth, $sameTimeLastMonth])
            ->sum('amount');
        $revenueDelta = $this->percentChange($revenueThisMonth, $revenueLastMonth);

        // Pending Orders
        $pendingOrders = ProcessHistory::where('status', 0)->count();

        // Active Users + Agents
        // status is stored as text ('active' / 'disable'); users created before it existed have none.
        $totalUsers = User::where(fn ($q) => $q->where('status', 'active')->orWhereNull('status'))->count();
        $totalAgents = Agent::where('status', 'active')->count();
        $activeUsersTotal = $totalUsers + $totalAgents;

        // Vehicle documents expiring within the alert window, and already expired
        $expiryService = app(DocumentExpiryService::class);
        $expiryStatuses = $expiryService->allDocuments()->countBy('status');
        $expiringDocs = $expiryStatuses->get(DocumentExpiryService::STATUS_WEEK, 0) + $expiryStatuses->get(DocumentExpiryService::STATUS_MONTH, 0);
        $expiredDocs = $expiryStatuses->get(DocumentExpiryService::STATUS_EXPIRED, 0);
        $expiryWindowDays = $expiryService->alertWindowDays();

        // --------------------------
        // Existing Stats
        // --------------------------
        $items = ProcessHistory::where('status',0)->orderBy('created_at', 'asc')->get();
        $countprocesshistory = ProcessHistory::count();
        $countdelivered = ProcessHistory::where('status', 4)->count();
        $countdeliveryinprogress = ProcessHistory::where('status', 3)->count();
        $countreadyfordelivery = ProcessHistory::where('status', 2)->count();
        $countprocessing = ProcessHistory::where('status', 1)->count();
        $countpending = $pendingOrders;
        $countVehiclepaperrenewal = VehiclePaperRenewal::count();
        $countVehicleRegistration = VehicleRegistration::count();
        $countChangeofownership = ChangeofOwnershipPrice::count();
        $countNewdriverlicense = NewDriverLicense::count();
        $countDriverlicenserenewal = DriverLicenseRenewal::count();
        $counInternationadriverlicense = InternationalDriverLicense::count();
        $counVehiclePlatenumber= DealerPlateNumber::count();
        $counOtherpermit= OtherPermit::count();
     
        return view('admin.dashboard', 
            compact(
                'user','userDetails',
                'items','countprocesshistory', 'countdelivered','countdeliveryinprogress',
                'countreadyfordelivery','countprocessing','countpending', 'countVehiclepaperrenewal',
                'countVehicleRegistration','countChangeofownership','countNewdriverlicense','countDriverlicenserenewal',
                'counInternationadriverlicense','counVehiclePlatenumber','counOtherpermit',

                // New stats
                'ordersToday', 'ordersTodayDelta',
                'ordersThisMonth', 'ordersMonthDelta',
                'revenueThisMonth', 'revenueDelta',
                'activeUsersTotal', 'expiringDocs', 'expiredDocs', 'expiryWindowDays'
            )
        );
    }

    /**
     * Percentage change from $previous to $current, rounded to 1 decimal place.
     * Returns null when there is nothing to compare against (previous is 0 but current isn't).
     */
    private function percentChange($current, $previous): ?float
    {
        if ($previous == 0) {
            return $current == 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    // --- Keep all your existing methods below ---
    public function getusers(){
        $items = User::latest()->get();
        return view('admin.pages.users.index', compact('items'));
    }
   
    public function editUser($id){
        $items = User::find(decrypt($id));
        abort_if(!$items, 404);

        // Accounts created at checkout often have no phone/address/gender yet;
        // fall back to what the customer typed on their latest application.
        $fromApplications = \App\Support\ApplicantProfile::fromApplications($items);

        return view('admin.pages.users.edit', compact('items', 'fromApplications'));
    }

    public function updateUserStatus(Request $request, $id)
    {
        $item = User::findOrFail($id);

        $data = $request->validate([
            'fullname' => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,' . $item->id,
            'phone'    => 'nullable|string|max:18',
            'address'  => 'nullable|string|max:255',
            'gender'   => 'nullable|in:male,female,other',
            'status'   => 'required|in:active,disable,delete',
        ]);

        if ($data['status'] == 'delete') {
            $item->delete();
            return redirect()->route('admin.users')->with('success', 'User account deleted successfully');
        }

        $item->fill($data);
        // Login checks status_id, so keep it in step with the status shown here.
        $item->status_id = $data['status'] == 'disable' ? 0 : 1;
        $item->save();

        return redirect()->back()->with('success', 'User account updated successfully');
    }

   public function contactMessage()
   {
      $contactMsgs = ContactMessage::latest()->get();
      return view('admin.pages.contactMessage.index', compact('contactMsgs'));
   }
   
    public function showContactMessage($id)
    {
        $items = ContactMessage::find(decrypt($id));
        return view('admin.pages.contactMessage.show', compact('items'));
    }

    public function showFAQ(){
        $data = FAQs::latest()->get();
        return view('admin.pages.faqs.index', compact('data'));
    }

    public function addFaqQuestion(){
        return view('admin.pages.faqs.add');
    }

    public function addFaqQuestionPost(Request $request){
        $validator = Validator::make($request->all(), [
            'question' => 'required',
            'answer' => 'required',
        ]);
    
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }
 
        try {
            FAQs::create($request->only(['question', 'answer']));
            return redirect()->back()->with('success', 'FAQ added successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to add FAQ.');
        }
    }

    public function editFaqQuestion($id){
        $data = FAQs::find(decrypt($id));
        return view('admin.pages.faqs.edit', compact('data'));
    }

    public function updateFaqQuestion(Request $request, $id){
        $item = FAQs::find($id);
        $item->question = $request->input('question');
        $item->answer = $request->input('answer');
        $item->save();
        return redirect()->back()->with('success', 'FAQ updated successfully');
    }

    public function settings(){
        return view('admin.pages.account.password');
    }

    public function postSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'oldpassword' => 'required|string',
            'password' => 'required|string|confirmed',
        ]);
        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        $user = auth('admin')->user();
        if (!Hash::check($request->oldpassword, $user->password)) {
            throw ValidationException::withMessages(['oldpassword' => 'The provided old password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->back()->with('success', 'Password changed successfully!');
    }

}