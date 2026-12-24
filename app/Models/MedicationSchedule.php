<?php

namespace App\Models;
use App\Models\UserMedication;
use App\Models\MedicationLog;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicationSchedule extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_medication_id',
        'dose_time',
        'days_of_week',
    ];

 public function getDaysOfWeekAttribute($value): array
{
    return $value ? explode(',', $value) : [];
}

public function setDaysOfWeekAttribute($value): void
{
    $this->attributes['days_of_week'] = is_array($value)
        ? implode(',', $value)
        : $value;
}

   public function userMedication()
{
    return $this->belongsTo(UserMedication::class, 'user_medication_id');
}

    public function logs()
    {
        return $this->hasMany(MedicationLog::class, 'schedule_id');
    }
    
}