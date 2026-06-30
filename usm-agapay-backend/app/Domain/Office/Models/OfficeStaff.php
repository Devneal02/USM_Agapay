<?php

namespace App\Domain\Office\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeStaff extends Model
{
    protected $table = 'office_staff';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'office_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }
}
