<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultantAvailability extends Model
{
    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $fillable = ['consultant_id', 'day_of_week', 'start_time', 'end_time'];

    protected $casts = ['day_of_week' => 'integer'];

    public function consultant()
    {
        return $this->belongsTo(Consultant::class);
    }
}
