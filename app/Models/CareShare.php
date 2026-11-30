<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareShare extends Model
{
    protected $primaryKey = 'share_id';

    // الحقول المسموح بتعبئتها
    protected $fillable = [
        'user_id',
        'child_id',
        'token_hash',
        'access_code_hash',
        'allow_meals',
        'allow_glucose',
        'allow_activities',
        'starts_at',
        'expires_at',
        'revoked_at',
    ];

    // إخفاء رموز الحماية عن استجابات API
    protected $hidden = [
        'token_hash',
        'access_code_hash',
    ];

    // تحويل أنواع البيانات
    protected $casts = [
        'allow_meals' => 'boolean',
        'allow_glucose' => 'boolean',
        'allow_activities' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    // العلاقة مع ولي الأمر
    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }

    // العلاقة مع الطفل
    public function child()
    {
        return $this->belongsTo(
            Child::class,
            'child_id',
            'child_id'
        );
    }

    // العلاقة مع التسجيلات الواردة
    public function submissions()
    {
        return $this->hasMany(
            SharedRecordSubmission::class,
            'share_id',
            'share_id'
        );
    }
}
