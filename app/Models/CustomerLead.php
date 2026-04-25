<?php

namespace App\Models;

use Database\Factories\CustomerLeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'email', 'phone', 'status', 'user_id'])]
class CustomerLead extends Model
{
    /** @use HasFactory<CustomerLeadFactory> */
    use HasFactory;

    /**
     * Get the marketing staff who created the lead.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
