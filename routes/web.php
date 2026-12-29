<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\ProductsController;
use App\Livewire\Auth\Login;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/ 

//Agent 
require __DIR__.'/admin.php';
require __DIR__.'/agent.php';
require __DIR__.'/user.php';



Route::get('/verifyemail/{token}', [RegisterController::class, 'verify']);
Route::get('/verify-email-code', [RegisterController::class, 'showVerificationCode'])->name('verification.code');
Route::post('/verify-email-code', [RegisterController::class, 'verifyCode'])->middleware('throttle:6,1')->name('verification.code.submit');
Route::post('/verify-email-code/resend', [RegisterController::class, 'resendVerificationCode'])->middleware('throttle:3,10')->name('verification.code.resend');
Route::post('/forget-password', [ForgotPasswordController::class, 'submitForgetPasswordForm'])->name('forget.password.post'); 
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetPasswordForm'])->name('reset.password.get');
Route::post('reset-password/', [ForgotPasswordController::class, 'submitResetPasswordForm'])->name('reset.password.post');
Route::get('/password/reset/', [ForgotPasswordController::class, 'showResetForm'])->name('password.request'); 
Route::get('/verification/notice', [VerificationController::class, 'notice'])->name('verification.notice');

Auth::routes(); 

Route::get('/', [FrontendController::class, 'index'])->name('index');
// Old address of the sign-in page.
Route::redirect('/signin', '/login')->name('signin');
Route::get('/signup', [FrontendController::class, 'signup'])->name('signup');
Route::get('/pricing', [PriceController::class, 'pricing'])->name('pricing'); 
Route::get('/processpapers', [FrontendController::class, 'processpapers'])->name('processpapers');
Route::get('/contactus', [FrontendController::class, 'contactus'])->name('contactus');
Route::post('/formcontactus', [FrontendController::class, 'submitForm'])->name('contactus.form'); 
// Community page retired: send old links and bookmarks to the homepage.
Route::get('/community', fn () => redirect(url('/'), 301))->name('community');
Route::get('/faq', [FrontendController::class, 'faq'])->name('faq');
Route::get('/aboutus', [FrontendController::class, 'aboutus'])->name('aboutus');
Route::get('/policy', [FrontendController::class, 'policy'])->name('policy');
Route::get('/howitwork', [FrontendController::class, 'howitwork'])->name('howitwork');
Route::get('/terms', [FrontendController::class, 'terms'])->name('terms');

//products

Route::get('/vehicle-registration', [ProductsController::class, 'vehicleRegistration'])->name('vehicle-registration');
Route::get('/int-drivers-license', [ProductsController::class, 'int_drivers_license'])->name('int-drivers-license');
Route::get('/change-ownership', [ProductsController::class, 'changeOwnership'])->name('change-ownership');

Route::post('/int-drivers-license/store', [ProductsController::class, 'international_license_store'])->name('international-license.store');
Route::get('/dealer-plate-number', [ProductsController::class, 'dealer_plate_number'])->name('dealer-plate-number');
Route::post('/dealer-plate-number/store', [ProductsController::class, 'dealer_plate_number_store'])->name('dealer-plate-number.store');
Route::get('/vehicle-renewal', [ProductsController::class, 'vehicle_renewal'])->name('vehicle-renewal');
Route::post('/vehicle-renewal/store', [ProductsController::class, 'vehicle_renewal_store'])->name('vehicle-renewal.store');
Route::get('/driver-license', [ProductsController::class, 'driver_license'])->name('driver-license');
Route::post('/driver-license/store', [ProductsController::class, 'driver_license_store'])->name('driver-license.store');

//pricing
Route::get('/get-state/pricing', [PriceController::class, 'getState']);
Route::post('/get-vehicle/renewal', [PriceController::class, 'getVehicleRenewalPrice']);
Route::get('/get-state/vehicleregistration/', [PriceController::class, 'getVehicleRegistration']);
Route::post('/get-vehicle-registration/price', [PriceController::class, 'getVehicleRegistrationPrice']);
Route::get('/get-state/changeofownership/', [PriceController::class, 'getChangeofOwnership']);
Route::post('/get-changeofownership/price', [PriceController::class, 'getChangeofOwnershipPrice']);
Route::post('/get-newdriverLicenses/length', [PriceController::class, 'getNewdriverLicensesLength']);
Route::post('/get-newdriverLicenses/price', [PriceController::class, 'getNewdriverLicensesPrice']);
Route::post('/get-driverLicenseRenewal/length', [PriceController::class, 'getDriverLicenseRenewalLength']);
Route::post('/get-driverLicenseRenewal/price', [PriceController::class, 'getDriverLicenseRenewalPrice']);
Route::get('/get-otherPermit', [PriceController::class, 'getOtherPermit']);
Route::post('/get-otherPermit/price', [PriceController::class, 'getOtherPermitPrice']);
Route::post('/get-internationaDriverLicense/length', [PriceController::class, 'getInternationaDriverLicenseLength']);
Route::post('/get-internationaDriverLicense/price', [PriceController::class, 'getInternationaDriverLicensePrice']);
 
// Payment routes
Route::get('/payment/initiate', [PaymentController::class, 'initiatePayment'])
    ->name('payment.initiate');

// Paystack sends customers and guests back here; the payment is verified with Paystack itself.
Route::get('/payment/callback', [PaymentController::class, 'handleGatewayCallback'])
    ->name('payment.callback');

// Paystack server-to-server notifications (signature checked; CSRF exempt in VerifyCsrfToken).
Route::post('/payment/paystack/webhook', PaystackWebhookController::class)
    ->name('payment.paystack.webhook');

Route::get('/application/success', [PaymentController::class, 'success'])
    ->name('application.success');
