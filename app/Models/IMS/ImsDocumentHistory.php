<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImsDocumentHistory extends Model
{
    use HasFactory;

    protected $table = 'ims_document_histories';

    protected $fillable = [
        'master_document_id',
        'document_request_id',
        'actor_id',
        'actor_name',
        'event_type',
        'source',
        'doc_number',
        'doc_title',
        'revision_number',
        'status',
        'issue_date',
        'revision_date',
        'detail_before',
        'detail_after',
        'changes',
        'notes',
        'file_path',
        'original_file_name',
        'event_at',
    ];

    protected $casts = [
        'revision_number' => 'integer',
        'issue_date' => 'date',
        'revision_date' => 'date',
        'changes' => 'array',
        'event_at' => 'datetime',
    ];

    public function masterDocument(): BelongsTo
    {
        return $this->belongsTo(ImsMasterDocument::class, 'master_document_id');
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(ImsDocumentRequest::class, 'document_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
