<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Child;
use App\Services\HealthAnalysisService;
use App\Services\TinyGuideAIService;
use App\Services\TinyGuideChatService;
use App\Services\TinyGuideRuleBasedChatService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TinyGuideChatController extends Controller
{
    public function chat(
        Request $request,
        HealthAnalysisService $healthAnalysisService,
        TinyGuideAIService $aiService,
        TinyGuideChatService $chatService,
        TinyGuideRuleBasedChatService $ruleChatService
    ) {
        set_time_limit(240);

        // 1. التحقق من المستخدم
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

        // 2. التحقق من المدخلات
        $validator = Validator::make(
            $request->all(),
            [
                'child_id' => ['required', 'integer'],
                'question' => [
                    'required',
                    'string',
                    'min:2',
                    'max:1000',
                ],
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
                'message' => 'بيانات الطلب غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // 3. منع الفترات المستقبلية
        $today = Carbon::now('Asia/Aden')->toDateString();

        if ($data['end_date'] > $today) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تحليل فترة مستقبلية.',
            ], 422);
        }

        // 4. التحقق من ملكية الطفل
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

        // 5. استخراج التحليل الصحي
        $healthAnalysis = $healthAnalysisService->analyze(
            $child,
            $data['start_date'],
            $data['end_date']
        );

        // 6. جلب الأنشطة
        $activities = Activity::where(
            'child_id',
            $child->child_id
        )
            ->whereBetween('activity_date', [
                $data['start_date'],
                $data['end_date'],
            ])
            ->orderBy('activity_date')
            ->orderBy('activity_time')
            ->get([
                'activity_name',
                'duration',
                'intensity',
                'activity_date',
                'activity_time',
            ]);

        // 7. استخراج الأنماط
        $aiAnalysis = $aiService->generate(
            $healthAnalysis
        );

        // 8. تجهيز سياق المحادثة
        $context = [
            'period' => [
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
            ],

            'summary' => $aiAnalysis['summary'] ?? [],

            'detected_patterns' =>
                $aiAnalysis['insights'] ?? [],

            'meal_patterns' =>
                $healthAnalysis['meal_analysis']
                    ['patterns_by_meal_type'] ?? [],

            'activities' => $activities->toArray(),
        ];

        // 9. محاولة الإجابة المباشرة من Laravel
        $directAnswer = $ruleChatService->answer(
            $data['question'],
            $healthAnalysis,
            $aiAnalysis,
            $activities->toArray()
        );

        // إذا وجد جواباً مباشراً، لا نستدعي Qwen
        if ($directAnswer !== null) {
            return response()->json([
                'success' => true,
                'message' => 'تمت الإجابة عن السؤال بنجاح.',
                'child_id' => $child->child_id,
                'answer' => $directAnswer,
                'model' => 'laravel_rules',
                'period' => $context['period'],
                'disclaimer' =>
                    'الإجابات إرشادية مبنية على البيانات المسجلة، ولا تمثل تشخيصاً طبياً أو بديلاً عن الطبيب.',
            ], 200);
        }

        // 10. الأسئلة التي تحتاج صياغة لغوية تستخدم Qwen
        $result = $chatService->chat(
            $data['question'],
            $context
        );

        if (!$result['success']) {
            return response()->json($result, 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'تمت الإجابة عن السؤال بنجاح.',
            'child_id' => $child->child_id,
            'answer' => $result['answer'],
            'model' => $result['model'] ?? 'qwen3:4b',
            'period' => $context['period'],
            'disclaimer' =>
                'الإجابات إرشادية مبنية على البيانات المسجلة، ولا تمثل تشخيصاً طبياً أو بديلاً عن الطبيب.',
        ], 200);
    }
}
