<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VehiclePaperRenewal;
use App\Models\DriverLicenseRenewal;
use App\Models\NewDriverLicense;
use App\Models\InternationalDriverLicense;
use App\Models\Wallet;
use App\Models\Order;
use Auth;
use Cart;

class CheckoutController extends Controller
{
    

    public function index(){
        
        //Revert cart data
        $cartItems = Cart::content();
        if( $cartItems->isEmpty() ){
         return redirect()->route('home.cart')->with('error', 'Your cart is Empty. Add Items to process to checkout.');
        } 
       
        // A number no earlier order has used, so payments and order items always match up.
        do {
            $orderNumber = str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::where('order_number', $orderNumber)->exists());
        $id = Auth::user()->id;
        $email = Auth::user()->email;
        $fullname = Auth::user()->fullname;
        $newdriverlicense = '';
        $driverlicenserenewal = '';
        $changeofownership = '';
        $dealerplatenumber = '';
        $vehiclerenewal = '';
        $vehicleregistration = '';
        $internationalDL = '';
        try{
            foreach ($cartItems as $items ){
          
                Order::create([
                    'user_id' => $id,
                    'user_email' => $email,
                    'userType' => 'user',
                    'order_number' => $orderNumber,
                    'process_id' => $items->model->process_id,
                    'product_name' => $items->model->process_type,
                    'product_amount' => $items->price,
                    'product_qty' => $items->qty,
                    'total' => $items->price * $items->qty,
                ]);
            }
         
            if ($items->model->process_type == 'Vehicle Paper Renewal') {
                $vehiclerenewal = VehiclePaperRenewal::where('process_id', $items->model->process_id)->first();
            }
            if ($items->model->process_type == 'Driver License Renewal') {
                $driverlicenserenewal = DriverLicenseRenewal::where('process_id', $items->model->process_id)->first();
            }
            if ($items->model->process_type == 'New Driver License') {
                $newdriverlicense = NewDriverLicense::where('process_id', $items->model->process_id)->first();
            }
            if ($items->model->process_type == 'International Driver License') {
                $internationalDL = InternationalDriverLicense::where('process_id', $items->model->process_id)->first();
            }
            // Amount to charge: the promo-code total if one was just applied, otherwise the cart total.
            $cartTotal = (float) Cart::total(2, '.', '');
            $totalToDisplay = session('new_total') ? (float) session('new_total') : $cartTotal;

            $walletBalance = Wallet::where('user_id', $id)
            ->where('userType', 'user')
            ->where('user_email', $email)->sum('amount');  

            // What payment may charge for this order: the total shown here, or that total less the
            // wallet balance if the customer ticks "use wallet" (PaymentController::chargeableAmount).
            session(['checkout_amount' => ['order' => $orderNumber, 'total' => $totalToDisplay, 'wallet' => (float) $walletBalance]]);
            //  dd($newdriverlicense);
            return view('user.pages.checkout', compact(
                'fullname', 'email', 
                'cartItems', 'orderNumber', 
                'newdriverlicense', 'driverlicenserenewal', 
                'changeofownership', 'dealerplatenumber',
                'vehiclerenewal', 'vehicleregistration', 'internationalDL', 'walletBalance',
                'totalToDisplay'
            ));
        } catch (\Exception $e) {
            return response()->json(['message' => 'An error', $e], 500);
        }
     }
 
     public function store(Request $request){
         $item = Order::whereOrderNumber($request->orderNo)->get();
 
         $amount = Order::whereOrderNumber($request->orderNo)->sum('total');
 
     }
}
