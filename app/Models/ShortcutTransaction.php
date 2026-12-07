<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortcutTransaction extends Model
{
    protected $fillable = [
        'event_id', 'payload_hash', 'source', 'type', 'amount_sen', 'currency',
        'payee', 'counts_as_expense', 'needs_review', 'occurred_at',
    ];

    protected $casts = [
        'amount_sen' => 'integer',
        'counts_as_expense' => 'boolean',
        'needs_review' => 'boolean',
        'occurred_at' => 'immutable_datetime',
    ];

    protected $hidden = ['payload_hash'];
}
