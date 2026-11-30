<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Services\HealthAnalysisService;
use App\Services\TinyGuideAIService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TinyGuideAIController extends Controller
{
    public function analyze(
        Request $request,
        HealthAnalysisService $healthAnalysisService,
        TinyGuideAIService $aiService
    ) {
        // التحقق من المستخدم
        $user = $request->user();

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح باستخدام المساعد الذكي.',
            ], 403);
        }

        // التحقق من البيانات
        $validator = Validator::make(
            $request->all(),
            [
                'child_id' => ['required', 'integer'],

                'start_date' => [
                    'required',
                    'date_format:Y-m-d',
                ],

                'end_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:start_date',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات التحليل غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // التحقق من ملكية الطفل
        $child = Child::where(
            'child_id',
            $data['child_id']
        )
            ->where('user_id', $user->user_id)
            ->first();

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' => 'الطفل غير موجود أو لا تملكين صلاحية الوصول إليه.',
            ], 404);
        }

        // منع الفترات المستقبلية
        $today = Carbon::now('Asia/Aden')->toDateString();

        if ($data['end_date'] > $today) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تحليل فترة مستقبلية.',
            ], 422);
        }

        // استخدام محرك التحليل الصحي الموجود دون تعديله
        $healthAnalysis = $healthAnalysisService->analyze(
            $child,
            $data['start_date'],
            $data['end_date']
        );

        // اكتشاف الأنماط وتوليد التوصيات
        $aiResult = $aiService->generate(
            $healthAnalysis
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تحليل البيانات واكتشاف الأنماط بنجاح.',

            'child_id' => $child->child_id,

            'period' => $healthAnalysis['period'],

            'ai_analysis' => $aiResult,
        ], 200);
    }
}