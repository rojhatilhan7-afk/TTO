<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TtoOrganization extends Model
{
    use Auditable;

    public static string $auditModule = 'usi';

    protected $fillable = [
        'name', 'tax_no', 'sector', 'city', 'contact_person', 'email', 'phone', 'website', 'notes', 'created_by',
    ];

    public function collaborations(): HasMany
    {
        return $this->hasMany(TtoCollaboration::class, 'organization_id');
    }

    public function supportRequests(): HasMany
    {
        return $this->hasMany(TtoSupportRequest::class, 'organization_id');
    }

    public function ventures(): HasMany
    {
        return $this->hasMany(TtoVenture::class, 'organization_id');
    }

    public function ipRecords(): HasMany
    {
        return $this->hasMany(TtoIpRecord::class, 'organization_id');
    }
}
