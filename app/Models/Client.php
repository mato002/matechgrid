<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = ['name', 'company', 'contact_name', 'email', 'phone', 'system_name', 'delivery_date', 'status', 'notes'];

    protected function casts(): array
    {
        return ['delivery_date' => 'date'];
    }

    public function feedbackEntries(): HasMany
    {
        return $this->hasMany(ClientFeedback::class);
    }
}
