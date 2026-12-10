<?php

namespace App\Models\IMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImsNotification extends Model
{
    use HasFactory;

    protected $table = 'ims_notifications';

    protected $fillable = [
        'target_role',
        'target_user_id',
        'document_request_id',
        'title',
        'message',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(ImsDocumentRequest::class, 'document_request_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('target_user_id', $user->id);
    }
}
