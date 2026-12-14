<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientFeedback extends Model
{
    protected $fillable = ['client_id', 'rating', 'feedback', 'received_at', 'approved'];

    protected function casts(): array
    {
        return ['received_at' => 'date', 'approved' => 'boolean'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
