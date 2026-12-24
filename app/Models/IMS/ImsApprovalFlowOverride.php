<?php

namespace App\Models\IMS;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImsApprovalFlowOverride extends Model
{
    use HasFactory;

    protected $table = 'ims_approval_flow_overrides';

    protected $fillable = [
        'dept',
        'div',
        'type_of_doc',
        'flow_roles',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'flow_roles' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
