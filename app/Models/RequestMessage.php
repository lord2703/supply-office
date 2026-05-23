<?php
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ── FILE 2: app/Models/RequestMessage.php ────────────────

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestMessage extends Model
{
    protected $fillable = [
        'item_request_id', 'sender_id', 'message', 'sender_role', 'is_read',
    ];

    protected $casts = ['is_read' => 'boolean'];

    public function itemRequest() { return $this->belongsTo(ItemRequest::class); }
    public function sender()      { return $this->belongsTo(User::class, 'sender_id'); }
}
