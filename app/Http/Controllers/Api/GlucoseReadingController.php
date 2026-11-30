<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Meal;
use App\Models\GlucoseReading;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GlucoseReadingController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | البحث عن الوجبة السابقة بفارق ساعتين بالضبط
    | لقراءة بعد الوجبة
    |--------------------------------------------------------------------------
    */

    private function findMealExactlyTwoHoursBefore(
        int $childId,
        Carbon $readingDateTime
    ): ?int {

        $mealDateTime = $readingDateTime
            ->copy()
            ->subMinutes(120);

        $meal = Meal::where('child_id', $childId)
            ->whereRaw(
                'TIMESTAMP(meal_date, meal_time) = ?',
                [
                    $mealDateTime->format('Y-m-d H:i:s'),
                ]
            )
            ->first();

        return $meal
            ? (int) $meal->meal_id
            : null;
    }


    /*
    |--------------------------------------------------------------------------
    | البحث عن أقرب وجبة قادمة لقراءة قبل الوجبة
    | خلال 60 دقيقة قبل الوجبة
    |--------------------------------------------------------------------------
    */

    private function findNearestNextMeal(
        int $childId,
        Carbon $readingDateTime
    ): ?int {

        $latestAllowedTime = $readingDateTime
            ->copy()
            ->addMinutes(60);

        $meal = Meal::where('child_id', $childId)
            ->whereRaw(
                'TIMESTAMP(meal_date, meal_time) > ?
                 AND TIMESTAMP(meal_date, meal_time) <= ?',
                [
                    $readingDateTime->format('Y-m-d H:i:s'),
                    $latestAllowedTime->format('Y-m-d H:i:s'),
                ]
            )
            ->orderBy('meal_date')
            ->orderBy('meal_time')
            ->first();

        return $meal
            ? (int) $meal->meal_id
            : null;
    }


    /*
    |--------------------------------------------------------------------------
    | حفظ قراءة السكر
    | POST /api/glucose-readings
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $user = $request->user();

        // التحقق من صلاحية ولي الأمر

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح بتسجيل قراءة السكر.',
            ], 403);
        }

        // التحقق من تحديد الطفل

        $childValidator = Validator::make(
            $request->all(),
            [
                'child_id' => [
                    'required',
                    'integer',
                ],
            ]
        );

        if ($childValidator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تحديد الطفل أولًا.',
                'errors' => $childValidator->errors(),
            ], 422);
        }

        // التأكد أن الطفل تابع لولي الأمر

        $child = Child::where(
            'user_id',
            $user->user_id
        )
            ->where(
                'child_id',
                $request->input('child_id')
            )
            ->first();

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' =>
                    'الطفل غير موجود أو لا تملكين صلاحية تسجيل قراءة له.',
            ], 404);
        }

        // التحقق من بيانات القراءة

        $validator = Validator::make(
            $request->all(),
            [
                'reading_type' => [
                    'required',
                    Rule::in([
                        'قبل الوجبة',
                        'بعد الوجبة',
                        'صائم',
                        'عشوائي',
                    ]),
                ],

                'glucose_level' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:999999.99',
                ],

                'unit' => [
                    'required',
                    Rule::in(['mg/dL']),
                ],

                'reading_date' => [
                    'required',
                    'date_format:Y-m-d',
                ],

                'reading_time' => [
                    'required',
                    'date_format:H:i:s',
                ],

                'meal_status' => [
                    Rule::requiredIf(
                        fn () =>
                            $request->input('reading_type') ===
                            'بعد الوجبة'
                    ),
                    'nullable',
                    Rule::in([
                        'الوجبة مسجلة في التطبيق',
                        'الوجبة غير مسجلة في التطبيق',
                    ]),
                ],
            ],
            [
                'reading_type.required' =>
                    'نوع القراءة مطلوب.',

                'glucose_level.required' =>
                    'مستوى السكر مطلوب.',

                'glucose_level.numeric' =>
                    'يجب إدخال مستوى سكر صحيح.',

                'glucose_level.gt' =>
                    'يجب أن يكون مستوى السكر أكبر من صفر.',

                'unit.required' =>
                    'وحدة القياس مطلوبة.',

                'reading_date.required' =>
                    'تاريخ القراءة مطلوب.',

                'reading_time.required' =>
                    'وقت القراءة مطلوب.',

                'meal_status.required' =>
                    'يجب تحديد حالة الوجبة.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' =>
                    'يرجى التحقق من بيانات قراءة السكر.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // =====================================
        // إنشاء تاريخ ووقت القراءة
        // =====================================

        $readingDateTime = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $data['reading_date'] . ' ' .
                $data['reading_time'],
            'Asia/Aden'
        );

        // التأكد أن القراءة ليست قبل ميلاد الطفل

        if (
            $readingDateTime->copy()->startOfDay()->lt(
                Carbon::parse($child->birth_date)->startOfDay()
            )
        ) {
            return response()->json([
                'success' => false,
                'message' =>
                    'لا يمكن تسجيل قراءة قبل تاريخ ميلاد الطفل.',
            ], 422);
        }

        // منع تسجيل قراءة بتاريخ أو وقت مستقبلي

        if (
            $readingDateTime->greaterThan(
                Carbon::now('Asia/Aden')
            )
        ) {
            return response()->json([
                'success' => false,
                'message' =>
                    'لا يمكن تسجيل قراءة بتاريخ أو وقت مستقبلي.',
            ], 422);
        }

        // =====================================
        // الربط حسب نوع القراءة
        // =====================================

        $mealId = null;

        // -------------------------------------
        // قراءة قبل الوجبة
        // -------------------------------------

        if ($data['reading_type'] === 'قبل الوجبة') {

            // البحث عن أقرب وجبة قادمة
            // خلال 60 دقيقة من وقت القراءة.

            $mealId = $this->findNearestNextMeal(
                $child->child_id,
                $readingDateTime
            );
        }

        // -------------------------------------
        // قراءة بعد الوجبة
        // -------------------------------------

        elseif (
            $data['reading_type'] === 'بعد الوجبة' &&
            ($data['meal_status'] ?? null) ===
                'الوجبة مسجلة في التطبيق'
        ) {

            // لا نربط القراءة إلا بالوجبة
            // التي يفصلها عنها 120 دقيقة بالضبط.

            $mealId = $this->findMealExactlyTwoHoursBefore(
                $child->child_id,
                $readingDateTime
            );
        }

        // -------------------------------------
        // قراءة بعد وجبة غير مسجلة
        // -------------------------------------

        elseif (
            $data['reading_type'] === 'بعد الوجبة' &&
            ($data['meal_status'] ?? null) ===
                'الوجبة غير مسجلة في التطبيق'
        ) {

            $mealId = null;
        }

        // -------------------------------------
        // قراءة الصائم أو العشوائي
        // -------------------------------------

        elseif (
            in_array(
                $data['reading_type'],
                ['صائم', 'عشوائي'],
                true
            )
        ) {

            $mealId = null;
        }

        // =====================================
        // حفظ قراءة السكر
        // =====================================

        $reading = GlucoseReading::create([

            'child_id' => $child->child_id,

            'reading_type' => $data['reading_type'],

            'glucose_level' => $data['glucose_level'],

            'unit' => $data['unit'],

            'reading_date' => $data['reading_date'],

            'reading_time' => $data['reading_time'],

            'meal_status' =>
                $data['reading_type'] === 'بعد الوجبة'
                    ? ($data['meal_status'] ?? null)
                    : null,

            'meal_id' => $mealId,

        ]);

        // =====================================
        // رسالة نتيجة الحفظ
        // =====================================

        if (
            $data['reading_type'] === 'قبل الوجبة' &&
            $mealId !== null
        ) {

            $message =
                'تم حفظ قراءة السكر وربطها بأقرب وجبة قادمة خلال 60 دقيقة.';

        } elseif (
            $data['reading_type'] === 'قبل الوجبة' &&
            $mealId === null
        ) {

            $message =
                'تم حفظ قراءة السكر دون ربطها بوجبة لعدم وجود وجبة خلال الساعة التالية.';

        } elseif (
            $data['reading_type'] === 'بعد الوجبة' &&
            $mealId !== null
        ) {

            $message =
                'تم حفظ قراءة السكر وربطها بالوجبة بعد مرور ساعتين بالضبط.';

        } elseif (
            $data['reading_type'] === 'بعد الوجبة' &&
            $mealId === null
        ) {

            $message =
                'تم حفظ القراءة، لكنها لم ترتبط بوجبة لأن توقيتها لا يطابق مرور ساعتين بالضبط بعد وجبة مسجلة.';

        } elseif ($data['reading_type'] === 'صائم') {

            $message = 'تم حفظ قراءة السكر الصائم بنجاح.';

        } else {

            $message = 'تم حفظ قراءة السكر العشوائية بنجاح.';
        }

        return response()->json([

            'success' => true,

            'message' => $message,

            'glucose_reading' => $reading,

        ], 201);
    }


    /*
    |--------------------------------------------------------------------------
    | عرض قراءات السكر للطفل
    | GET /api/glucose-readings?child_id=1
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $user = $request->user();

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح بعرض قراءات السكر.',
            ], 403);
        }

        $validated = $request->validate([
            'child_id' => [
                'required',
                'integer',
            ],
        ]);

        // التأكد من ملكية الطفل

        $child = Child::where(
            'user_id',
            $user->user_id
        )
            ->where(
                'child_id',
                $validated['child_id']
            )
            ->first();

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' =>
                    'الطفل غير موجود أو لا تملكين صلاحية عرض قراءاته.',
            ], 404);
        }

        // جلب قراءات الطفل

        $readings = GlucoseReading::where(
            'child_id',
            $child->child_id
        )
            ->orderByDesc('reading_date')
            ->orderByDesc('reading_time')
            ->orderByDesc('glucose_reading_id')
            ->get();

        return response()->json([
            'success' => true,
            'glucose_readings' => $readings,
        ], 200);
    }


    /*
    |--------------------------------------------------------------------------
    | حذف قراءة السكر
    | DELETE /api/glucose-readings/{readingId}
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Request $request,
        int $readingId
    ) {

        $user = $request->user();

        if (
            !$user ||
            $user->role !== 'parent' ||
            !$user->is_active
        ) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسموح بحذف قراءة السكر.',
            ], 403);
        }

        // التأكد أن القراءة تتبع طفلًا تابعًا لولي الأمر

        $reading = GlucoseReading::where(
            'glucose_reading_id',
            $readingId
        )
            ->whereHas('child', function ($query) use ($user) {
                $query->where('user_id', $user->user_id);
            })
            ->first();

        if (!$reading) {
            return response()->json([
                'success' => false,
                'message' =>
                    'قراءة السكر غير موجودة أو لا تملكين صلاحية حذفها.',
            ], 404);
        }

        $reading->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف قراءة السكر بنجاح.',
        ], 200);
    }
}
