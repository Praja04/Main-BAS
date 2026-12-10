<?php

namespace App\Models\IMS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImsMasterDocument extends Model
{
    use HasFactory;

    protected $table = 'ims_master_documents';

    protected $fillable = [
        'doc_number',
        'doc_title',
        'type_of_doc',
        'dept',
        'div',
        'revision_number',
        'file_path',
        'original_file_name',
        'effective_date',
        'issue_date',
        'revision_date',
        'status',
        'pic',
    ];

    protected $casts = [
        'revision_number' => 'integer',
        'effective_date' => 'date',
        'issue_date' => 'date',
        'revision_date' => 'date',
    ];

    public function documentRequests(): HasMany
    {
        return $this->hasMany(ImsDocumentRequest::class, 'master_document_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ImsDocumentHistory::class, 'master_document_id')
            ->orderByDesc('event_at')
            ->orderByDesc('id');
    }
}
