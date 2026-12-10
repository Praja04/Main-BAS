<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImsDocumentApprovalStep extends Model
{
    use HasFactory;

    protected $table = 'ims_document_approval_steps';

    protected $fillable = [
        'document_request_id',
        'step_order',
        'approver_role',
        'approver_id',
        'status',
        'remarks',
        'acted_at',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'acted_at' => 'datetime',
    ];

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(ImsDocumentRequest::class, 'document_request_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
