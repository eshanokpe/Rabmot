<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'status',
        'commission_eligible',
        'commission_rate_override',
        'effective_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'commission_eligible' => 'boolean',
    ];

    /**
     * The services Rabmot offers: the only names an admin can price. Taken from the
     * process-type registry so the list stays in step with the services themselves.
     */
    public static function catalogue(): array
    {
        $labelOverrides = ['last_plate_number' => 'Dealer Plate Number'];

        return collect(\App\Support\ProcessTypeRecords::services())
            ->map(fn ($service, $key) => $labelOverrides[$key] ?? $service['label'])
            ->values()
            ->all();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
