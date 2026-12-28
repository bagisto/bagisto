<?php

namespace Webkul\RMA\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\RMA\Contracts\RMAMessage as RMAMessageContract;

class RMAMessage extends Model implements RMAMessageContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rma_messages';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'message',
        'rma_id',
        'is_admin',
        'attachment_path',
        'attachment',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_admin' => 'boolean',
    ];

    /**
     * The attributes appended to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'attachment_url',
    ];

    /**
     * The url the attachment is served from.
     * The message records the stored path, so the configured disk decides the url, not the app's address.
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (empty($this->attachment_path)) {
            return null;
        }

        return auth()->guard('admin')->check()
            ? route('admin.sales.rma.requests.attachment', $this->id)
            : route('shop.customers.account.rma.attachment', $this->id);
    }

    /**
     * Get the RMA that owns the message.
     */
    public function rma()
    {
        return $this->belongsTo(RMA::class);
    }
}
