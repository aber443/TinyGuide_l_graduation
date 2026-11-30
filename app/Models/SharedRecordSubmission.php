<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SharedRecordSubmission extends Model
{
    protected $primaryKey = 'submission_id';

    protected $fillable = [
        'share_id',
        'record_type',
        'record_data',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'record_data' => 'array',
        'reviewed_at' => 'datetime',
    ];

    // المشاركة المرتبطة بالتسجيل
    public function share()
    {
        return $this->belongsTo(
            CareShare::class,
            'share_id',
            'share_id'
        );
    }

    // ولي الأمر الذي راجع التسجيل
    public function reviewer()
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by_user_id',
            'user_id'
        );
    }
}