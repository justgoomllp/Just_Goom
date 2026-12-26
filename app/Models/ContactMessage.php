<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'emailed_at',
    ];

    /** emailed_at stays empty when the notification email could not be sent. */
    protected $casts = [
        'emailed_at' => 'datetime',
    ];
}
