<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إنشاء جدول إرشادات التطبيق.
     */
    public function up(): void
    {
        Schema::create('guidance_pages', function (Blueprint $table) {

            // المعرّف الفريد لكل إرشاد
            $table->id('guidance_page_id');

            // عنوان الإرشاد
            $table->string('title');

            // الوصف المختصر
            $table->text('description');

            // اسم الأيقونة المستخدمة في Flutter
            $table->string('icon')->default('menu_book');

            // لون الإرشاد بصيغة HEX
            $table->string('color', 7)->default('#35A89C');

            // خطوات استخدام الميزة
            $table->json('details');

            // ترتيب ظهور الإرشاد
            $table->unsignedInteger('display_order')->default(1);

            // حالة الإرشاد: مفعّل أو معطّل
            $table->boolean('is_active')->default(true);

            // تاريخ الإنشاء وآخر تعديل
            $table->timestamps();

            // تسريع جلب الإرشادات المفعّلة حسب الترتيب
            $table->index(['is_active', 'display_order']);

        });
    }

    /**
     * التراجع عن إنشاء الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('guidance_pages');
    }
};