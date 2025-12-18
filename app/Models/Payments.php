<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payments extends Model
{
    use HasFactory;
    protected $table = 'payments';


    protected $fillable = [
        'user_id',
        'course_id',
        'status',
        'payment_intent_id',
        'currency',
    ];
}
