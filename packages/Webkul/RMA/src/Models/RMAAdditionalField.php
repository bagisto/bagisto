<?php

namespace Webkul\RMA\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\RMA\Contracts\RMAAdditionalField as RMAAdditionalFieldContracts;

class RMAAdditionalField extends Model implements RMAAdditionalFieldContracts
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rma_additional_fields';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'rma_id',
        'rma_custom_field_id',
        'value',
    ];

    /**
     * Get the custom field the value belongs to.
     *
     * @return BelongsTo
     */
    public function customField()
    {
        return $this->belongsTo(RMACustomFieldProxy::modelClass(), 'rma_custom_field_id', 'id');
    }
}
