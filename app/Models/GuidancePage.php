<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuidancePage extends Model
{
    /**
     * اسم الجدول في قاعدة البيانات
     */
    protected $table = 'guidance_pages';

    /**
     * المفتاح الأساسي
     */
    protected $primaryKey = 'guidance_page_id';

    /**
     * الحقول المسموح بإضافتها وتعديلها
     */
    protected $fillable = [
        'title',
        'description',
        'icon',
        'color',
        'details',
        'display_order',
        'is_active',
    ];

    /**
     * تحويل البيانات إلى أنواعها الصحيحة
     */
    protected $casts = [
        'details' => 'array',
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * جلب الإرشادات المفعّلة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ترتيب الإرشادات حسب ترتيب ظهورها
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')
                     ->orderBy('guidance_page_id');
    }
}