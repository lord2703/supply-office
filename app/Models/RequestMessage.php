<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Chat message on a Purchase Request.
class RequestMessage extends Model
{
    protected $fillable = [
        'item_request_id', 'sender_id', 'message', 'sender_role', 'is_read',
    ];

    protected $casts = ['is_read' => 'boolean'];

    // Gets the Purchase Request.
    public function itemRequest() { return $this->belongsTo(ItemRequest::class); }
    // Gets the user who sent it.
    public function sender()      { return $this->belongsTo(User::class, 'sender_id'); }
}
