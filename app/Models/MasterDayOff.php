<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterDayOff extends Model
{
    protected $table = 'master_days_off';

    protected $fillable = [
        'master_id',
        'date',
        'is_all_day',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'date' => 'date',
        'is_all_day' => 'boolean',
    ];

    public function master(): BelongsTo
    {
        return $this->belongsTo(User::class, 'master_id');
    }
}
