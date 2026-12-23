<?php

namespace Webkul\RMA\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\RMA\Contracts\RMAReason as RMAReasonContract;

class RMAReason extends Model implements RMAReasonContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rma_reasons';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'status',
        'position',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'boolean',
        'position' => 'integer',
        'is_admin' => 'boolean',
    ];

    /**
     * Define has many relationship with rma resolution.
     */
    public function reasonResolutions(): HasMany
    {
        return $this->hasMany(RMAReasonResolution::class, 'rma_reason_id');
    }
}
