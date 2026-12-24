<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImsDocumentAccessLog extends Model
{
    use HasFactory;

    protected $table = 'ims_document_access_logs';

    public $timestamps = false;

    protected $fillable = [
        'document_type',
        'document_id',
        'doc_number',
        'doc_title',
        'action',
        'user_id',
        'user_name',
        'user_nik',
        'user_dept',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
