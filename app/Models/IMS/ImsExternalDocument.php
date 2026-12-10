<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImsExternalDocument extends Model
{
    use HasFactory;

    protected $table = 'ims_external_documents';

    protected $fillable = [
        'year_of_issue',
        'doc_title',
        'source',
        'status',
        'file_path',
        'original_file_name',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'year_of_issue' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
