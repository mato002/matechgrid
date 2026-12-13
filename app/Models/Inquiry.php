<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = ['type', 'name', 'email', 'phone', 'company', 'category', 'subject', 'product_or_service', 'message', 'budget', 'timeline', 'preferred_date', 'contact_method', 'status', 'internal_notes', 'follow_up_at', 'rescheduled_at'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'follow_up_at' => 'date', 'rescheduled_at' => 'datetime'];
    }
}
