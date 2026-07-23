<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class MeasurementAsset extends Model
{
    protected $table = 'measurement_assets';

    protected $fillable = [
        'asset_code',
        'equipment_name',
        'equipment_category',
        'equipment_type',
        'department_id',
        'owner_id',
        'location',
        'provider',
        'calibration_method',
        'calibration_interval_months',
        'last_calibration_date',
        'next_calibration_date',
        'certificate_number',
        'status',
        'remarks',
    ];

    protected $casts = [
        'last_calibration_date' => 'date',
        'next_calibration_date' => 'date',
        'calibration_interval_months' => 'integer',
    ];

    /**
     * Relationship to Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Relationship to User (PIC / Owner).
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Accessor for remaining days until next calibration.
     * returns null if next_calibration_date is not set.
     */
    public function getRemainingDaysAttribute(): ?int
    {
        if (!$this->next_calibration_date) {
            return null;
        }

        $today = Carbon::today();
        $nextDate = Carbon::parse($this->next_calibration_date)->startOfDay();

        return (int) $today->diffInDays($nextDate, false);
    }

    /**
     * Accessor for remaining days status classification.
     */
    public function getRemainingDaysStatusAttribute(): string
    {
        $days = $this->remaining_days;
        if ($days === null) {
            return 'none';
        }

        if ($days <= 0) {
            return 'overdue';
        }
        if ($days <= 30) {
            return 'orange';
        }
        if ($days <= 60) {
            return 'yellow';
        }
        return 'green';
    }
}
