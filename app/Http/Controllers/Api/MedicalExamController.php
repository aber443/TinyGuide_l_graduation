<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\MedicalExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class MedicalExamController extends Controller
{
    /**
     * جلب الفحوصات الطبية الخاصة بالطفل.
     */
    public function index(Request $request, $childId)
    {
        $user = $request->user();

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح بعرض الفحوصات الطبية.',
            ], 403);
        }

        // التأكد من ملكية الطفل
        $child = Child::where('child_id', $childId)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' => 'الطفل غير موجود أو لا تملكين صلاحية الوصول إليه.',
            ], 404);
        }

        $exams = MedicalExam::where('child_id', $child->child_id)
            ->orderByDesc('exam_date')
            ->orderByDesc('created_at')
            ->get([
                'medical_exam_id',
                'child_id',
                'exam_name',
                'exam_date',
                'attachment_path',
                'created_at',
                'updated_at',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب الفحوصات الطبية بنجاح.',
            'data' => $exams,
        ], 200);
    }

    /**
     * تسجيل فحص طبي جديد مع الصورة.
     */
    public function store(Request $request, $childId)
    {
        $user = $request->user();

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح بتسجيل فحص طبي.',
            ], 403);
        }

        // التأكد من ملكية الطفل
        $child = Child::where('child_id', $childId)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' => 'الطفل غير موجود أو لا تملكين صلاحية الوصول إليه.',
            ], 404);
        }

        // التحقق من البيانات حسب أعمدة الجدول الفعلية
        $validator = Validator::make(
            $request->all(),
            [
                'exam_name' => [
                    'required',
                    'string',
                    'max:80',
                ],

                'exam_date' => [
                    'required',
                    'date_format:Y-m-d',
                ],

                'attachment' => [
                    'required',
                    'image',
                    'max:5120',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الفحص الطبي غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $attachmentPath = null;

        try {

            // حفظ الصورة في التخزين العام
            $attachmentPath = $request->file('attachment')
                ->store('medical_exams', 'public');

            if (!$attachmentPath) {
                throw new \RuntimeException(
                    'تعذر حفظ صورة الفحص الطبي.'
                );
            }

            // حفظ الفحص في قاعدة البيانات
            $exam = MedicalExam::create([
                'child_id' => $child->child_id,
                'exam_name' => $request->exam_name,
                'exam_date' => $request->exam_date,
                'attachment_path' => $attachmentPath,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تسجيل الفحص الطبي بنجاح.',
                'data' => $exam,
            ], 201);

        } catch (\Throwable $e) {

            // حذف الصورة إذا فشل تسجيل الفحص
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تسجيل الفحص الطبي.',
            ], 500);
        }
    }
}
