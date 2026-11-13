<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessHistory extends Model
{ 
    use HasFactory;

    // Order status as stored in process_histories.status (the same scheme the
    // Document Process page, customer emails and reports use).
    public const STATUS_LABELS = [
        '0' => 'Pending',
        '1' => 'Processing',
        '2' => 'Ready for Delivery',
        '3' => 'Delivery in Progress',
        '4' => 'Delivered',
    ];

    protected $casts = [
        'status_history' => 'array',
        'estimated_completion_date' => 'date',
    ];

    protected $fillable = [
        'user_id', 
        'owner_id', 
        'userType',
        'user_email',
        'userType', 
        'process_number', 
        'process_id' , 
        'process_type' ,
        'process_DLR_lengthofyears',
        'process_NDL_lengthofyear',
        'process_CO_vc',
        'process_CO_vl' ,
        'process_VR_name', 
        'process_VR_vehicleregistrationType' ,
        'process_VR_numberplate', 
        'process_VR_preferrednumber', 
        'process_VPR_vehicleType', 
        'process_VPR_vehicleLicense', 
        'process_VPR_roadWorthiness', 
        'process_VPR_thirdPartyInsurance', 
        'process_VPR_vehicleInspectionPickanddrop', 
        'process_VPR_hackneyPermit', 
        'process_DPN_processtype', 
        'process_DPN_fullname', 
        'totalamount',
        
        'location',
        'lagos_address',
        'address',
        'delivery_option',
        'scan_email',
        'status',
        'status_history',
        'estimated_completion_date',
        'internal_admin_notes',
        'assigned_admin_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ✅ Added missing relationship
    public function adminAssigned(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }
}
