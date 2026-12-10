<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImsDocumentRequest extends Model
{
    use HasFactory;

    protected $table = 'ims_document_requests';

    protected $fillable = [
        'req_number',
        'request_date',
        'issue_date',
        'user_id',
        'requester_name',
        'dept',
        'div',
        'type_of_req',
        'revision_number',
        'type_of_doc',
        'master_document_id',
        'doc_number',
        'doc_title',
        'detail_before',
        'detail_after',
        'file_path',
        'original_file_name',
        'current_step_order',
        'current_step_role',
        'status',
        'revision_count',
        'completed_at',
    ];

    protected $casts = [
        'request_date' => 'date',
        'issue_date' => 'date',
        'revision_number' => 'integer',
        'current_step_order' => 'integer',
        'revision_count' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function masterDocument(): BelongsTo
    {
        return $this->belongsTo(ImsMasterDocument::class, 'master_document_id');
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(ImsDocumentApprovalStep::class, 'document_request_id')
            ->orderBy('step_order');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ImsNotification::class, 'document_request_id');
    }
}
