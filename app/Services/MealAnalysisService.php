<?php
namespace App\Services;

use App\Models\Child;
use App\Models\GlucoseReading;
use App\Models\Meal;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MealAnalysisService
{
    // قراءة ما قبل الوجبة: خلال 60 دقيقة قبل الوجبة.
    private const BEFORE_MEAL_WINDOW = 60;

    // قراءة ما بعد الوجبة: من وقت الوجبة وحتى مرور 120 دقيقة.
    // نختار قراءة واحدة فقط، الأقرب إلى وقت الوجبة بعد تسجيلها.
    private const AFTER_MEAL_MINUTES = 120;

    // أنواع القراءات كما تُحفظ في قاعدة البيانات.
    private const BEFORE_MEAL_READING_TYPE = 'قبل الوجبة';
    private const AFTER_MEAL_READING_TYPE = 'بعد الوجبة';
    private const REGISTERED_MEAL_STATUS = 'الوجبة مسجلة في التطبيق';

    // حدود تصنيف قراءات تحليل الوجبات.
    private const LOW_GLUCOSE_THRESHOLD = 70;
    private const HIGH_GLUCOSE_THRESHOLD = 180;

    /**
     * تحليل العلاقة بين الوجبات وقراءات السكر.
     */
    public function analyze(
        Child $child,
        string $startDate,
        string $endDate
    ): array {

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        if ($start->greaterThan($end)) {
            throw new \InvalidArgumentException(
                'تاريخ البداية يجب أن يسبق تاريخ النهاية.'
            );
        }

        // =====================================
        // 1. جلب وجبات الطفل خلال الفترة
        // =====================================

        $meals = Meal::where(
            'child_id',
            $child->child_id
        )
            ->whereBetween('meal_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->orderBy('meal_date')
            ->orderBy('meal_time')
            ->get();

        // =====================================
        // 2. جلب جميع قراءات السكر للطفل
        // =====================================

        // نجلب يومًا إضافيًا قبل وبعد الفترة
        // حتى لا نفقد القراءات القريبة من حدود الفترة.

        $readings = GlucoseReading::where(
            'child_id',
            $child->child_id
        )
            ->whereBetween('reading_date', [
                $start->copy()->subDay()->toDateString(),
                $end->copy()->addDay()->toDateString(),
            ])
            ->orderBy('reading_date')
            ->orderBy('reading_time')
            ->get();

        // تجهيز التاريخ والوقت لكل قراءة.
        $readings = $readings->map(function ($reading) {

            $reading->analysis_datetime =
                $this->combineDateAndTime(
                    $reading->reading_date,
                    $reading->reading_time
                );

            return $reading;
        });

        // =====================================
        // 3. ربط قراءة واحدة قبل وواحدة بعد لكل وجبة
        // =====================================

        // نختار القراءة الأقرب لوقت الوجبة من كل جهة.
        // أي قراءات أخرى لا تدخل في دائرة تحليل الوجبات أو المقارنة.
        // لا نكرر قراءة واحدة بين وجبتين.
        $usedReadingIds = [];

        $classifiedReadings = collect();

        $pairedComparisons = collect();

        foreach ($meals as $meal) {

            $mealDateTime = $this->combineDateAndTime(
                $meal->meal_date,
                $meal->meal_time
            );

            // القراءة الأقرب قبل الوجبة خلال 60 دقيقة (دون وقت الوجبة نفسه).
            $beforeReading = $this->findEligibleReadings(
                $readings,
                $mealDateTime,
                -self::BEFORE_MEAL_WINDOW,
                0,
                self::BEFORE_MEAL_READING_TYPE,
                $usedReadingIds,
                $meals
            )->first();

            if ($beforeReading !== null) {
                $usedReadingIds[] = (int) $beforeReading->glucose_reading_id;
                $formatted = $this->formatReading(
                    $beforeReading,
                    $meal,
                    $mealDateTime,
                    'before_meal'
                );
                $formatted['is_selected_for_comparison'] = true;
                $formatted['classification_label'] =
                    'أقرب قراءة قبل الوجبة، خلال الساعة السابقة';
                $classifiedReadings->push($formatted);
            }

            // القراءة الأقرب بعد الوجبة من الدقيقة صفر وحتى الدقيقة 120.
            $afterReading = $this->findEligibleReadings(
                $readings,
                $mealDateTime,
                0,
                self::AFTER_MEAL_MINUTES,
                self::AFTER_MEAL_READING_TYPE,
                $usedReadingIds,
                $meals
            )->first();

            if ($afterReading !== null) {
                $usedReadingIds[] = (int) $afterReading->glucose_reading_id;
                $formatted = $this->formatReading(
                    $afterReading,
                    $meal,
                    $mealDateTime,
                    'within_window',
                    'reference_window',
                    'أقرب قراءة بعد الوجبة، خلال أول ساعتين'
                );
                $formatted['is_selected_for_comparison'] = true;
                $classifiedReadings->push($formatted);
            }

            // ---------------------------------
            // المقارنة بين القراءتين المختارتين
            // ---------------------------------

            if (
                $beforeReading !== null &&
                $afterReading !== null
            ) {

                $beforeValue = (float)
                    $beforeReading->glucose_level;

                $afterValue = (float)
                    $afterReading->glucose_level;

                $difference = round(
                    $afterValue - $beforeValue,
                    2
                );

                $minutesBeforeMeal =
                    $beforeReading->analysis_datetime
                        ->diffInSeconds(
                            $mealDateTime,
                            false
                        ) / 60;

                $minutesAfterMeal =
                    $mealDateTime->diffInSeconds(
                        $afterReading->analysis_datetime,
                        false
                    ) / 60;

                $pairedComparisons->push([

                    'meal_id' => $meal->meal_id,

                    'meal_type' => $meal->meal_type,

                    'meal_date' => Carbon::parse(
                        $meal->meal_date
                    )->toDateString(),

                    'meal_time' => (string) $meal->meal_time,

                    'before_reading' => [

                        'glucose_reading_id' =>
                            $beforeReading->glucose_reading_id,

                        'glucose_level' => $beforeValue,

                        'reading_datetime' =>
                            $beforeReading->analysis_datetime
                                ->toDateTimeString(),

                        'minutes_before_meal' =>
                            round($minutesBeforeMeal, 2),
                    ],

                    'after_reading' => [

                        'glucose_reading_id' =>
                            $afterReading->glucose_reading_id,

                        'glucose_level' => $afterValue,

                        'reading_datetime' =>
                            $afterReading->analysis_datetime
                                ->toDateTimeString(),

                        'minutes_after_meal' =>
                            round($minutesAfterMeal, 2),
                    ],

                    'glucose_difference' => $difference,

                    'change_direction' =>
                        $difference > 0
                            ? 'increase'
                            : (
                                $difference < 0
                                    ? 'decrease'
                                    : 'unchanged'
                            ),

                    'unit' => $afterReading->unit,
                ]);
            }
        }

        // القراءة الوحيدة المختارة بعد كل وجبة.
        $linkedAfterMealReadings = $classifiedReadings
            ->where('classification', 'within_window')
            ->map(function ($reading) {

                $reading['timing_label'] =
                    $reading['classification_label'] ??
                    'قراءة بعد الوجبة خلال أول ساعتين';

                $reading['classification_label'] =
                    $reading['glucose_classification_label'] ?? null;

                return $reading;
            })
            ->sortBy('reading_datetime')
            ->values();

        // =====================================
        // 4. ترتيب النتائج
        // =====================================

        $classifiedReadings = $classifiedReadings
            ->sortBy('reading_datetime')
            ->values();

        $withinWindow = $classifiedReadings
            ->where('classification', 'within_window')
            ->values();

        $beforeMealReadings = $classifiedReadings
            ->where('classification', 'before_meal')
            ->values();

        $referenceWindowReadings = $withinWindow
            ->where('timing_category', 'reference_window')
            ->values();

        // =====================================
        // 5. تجهيز قراءات دائرة تحليل الوجبات
        // =====================================

        // تجمع أقرب قراءة قبل كل وجبة وأقرب قراءة بعدها فقط.
        // بقية القراءات والصائم والعشوائي مستبعدة من الدائرة.

        $mealAnalysisReadings = $beforeMealReadings
            ->concat($linkedAfterMealReadings)
            ->unique('glucose_reading_id')
            ->map(function ($reading) {

                if (!isset($reading['timing_label'])) {
                    $reading['timing_label'] =
                        $reading['classification_label'] ?? null;
                }

                $reading['classification_label'] =
                    $reading['glucose_classification_label'] ?? null;

                return $reading;
            })
            ->sortBy('reading_datetime')
            ->values();

        // =====================================
        // القراءات المستقلة خارج شروط الربط
        // =====================================

        $eligibleMealReadingIds = $mealAnalysisReadings
            ->pluck('glucose_reading_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $outsideWindowReadings = $readings
            ->filter(function ($reading) use (
                $eligibleMealReadingIds,
                $start,
                $end
            ) {

                if (!in_array($reading->reading_type, [
                    self::BEFORE_MEAL_READING_TYPE,
                    self::AFTER_MEAL_READING_TYPE,
                ], true)) {
                    return false;
                }

                if (
                    !$reading->analysis_datetime
                        ->betweenIncluded($start, $end)
                ) {
                    return false;
                }

                return !in_array(
                    (int) $reading->glucose_reading_id,
                    $eligibleMealReadingIds,
                    true
                );
            })
            ->map(function ($reading) {

                $category = $this->glucoseCategory(
                    (float) $reading->glucose_level
                );

                return [

                    'glucose_reading_id' =>
                        $reading->glucose_reading_id,

                    'glucose_level' =>
                        (float) $reading->glucose_level,

                    'reading_type' =>
                        $reading->reading_type,

                    'unit' =>
                        $reading->unit,

                    'reading_datetime' =>
                        $reading->analysis_datetime->toDateTimeString(),

                    'glucose_category' => $category,

                    'glucose_classification_label' => match ($category) {
                        'low' => 'منخفض',
                        'in_range' => 'ضمن النطاق',
                        'high' => 'مرتفع',
                    },

                    'classification' => 'outside_window',

                    'classification_label' =>
                        'قراءة مستقلة خارج شروط ربط الوجبات',
                ];
            })
            ->sortBy('reading_datetime')
            ->values();

        // =====================================
        // تصنيف قراءات دائرة الوجبات
        // =====================================

        $lowReadings = $mealAnalysisReadings
            ->where('glucose_category', 'low')
            ->values();

        $inRangeReadings = $mealAnalysisReadings
            ->where('glucose_category', 'in_range')
            ->values();

        $highReadings = $mealAnalysisReadings
            ->where('glucose_category', 'high')
            ->values();

        $mealAnalysisCount = $mealAnalysisReadings->count();

        $linkedCount = $linkedAfterMealReadings->count();

        $percentage = fn (int $count): float =>
            $mealAnalysisCount === 0
                ? 0.0
                : round($count * 100 / $mealAnalysisCount, 2);

        // لا توجد فترة سماح بعد الوجبة.
        $gracePeriodReadings = collect();

        // توزيع القراءات المرتفعة حسب التاريخ.
        $highReadingsByDay = $highReadings
            ->groupBy(
                fn ($reading) =>
                    substr($reading['reading_datetime'], 0, 10)
            )
            ->map(fn ($items, $date) => [
                'date' => $date,
                'count' => $items->count(),
            ])
            ->values()
            ->all();

        // =====================================
        // 6. تجهيز تفاصيل كل وجبة
        // =====================================

        $mealDetails = $meals->map(
            function ($meal) use (
                $classifiedReadings,
                $pairedComparisons,
                $linkedAfterMealReadings
            ) {

                $mealReadings = $classifiedReadings
                    ->where('meal_id', $meal->meal_id)
                    ->values();

                $beforeReadings = $mealReadings
                    ->where('classification', 'before_meal')
                    ->values();

                $afterReadings = $mealReadings
                    ->where('classification', 'within_window')
                    ->values();

                $before = $beforeReadings
                    ->firstWhere('is_selected_for_comparison', true)
                    ?? $beforeReadings->first();

                $after = $afterReadings
                    ->firstWhere('is_selected_for_comparison', true)
                    ?? $afterReadings->first();

                $comparison = $pairedComparisons
                    ->firstWhere(
                        'meal_id',
                        $meal->meal_id
                    );

                return [

                    'meal_id' => $meal->meal_id,

                    'meal_type' => $meal->meal_type,

                    'meal_date' => Carbon::parse(
                        $meal->meal_date
                    )->toDateString(),

                    'meal_time' => (string) $meal->meal_time,

                    'ingredients' => $this->decodeIngredients(
                        $meal->ingredients
                    ),

                    'linked_readings_count' =>
                        $mealReadings->count(),

                    // القراءة الأساسية المستخدمة في المقارنة.
                    'before_meal_reading' => $before,

                    'after_meal_reading' => $after,

                    // قراءة واحدة قبل وقراءة واحدة بعد الوجبة بحد أقصى.
                    'before_meal_readings' => $beforeReadings->all(),

                    'after_meal_glucose_readings' => $afterReadings->all(),

                    'comparison' => $comparison,

                    'has_complete_comparison' =>
                        $comparison !== null,

                    'within_window_count' =>
                        $afterReadings->count(),

                    'reference_window_count' =>
                        $afterReadings
                            ->where('timing_category', 'reference_window')
                            ->count(),

                    'grace_period_count' => 0,

                    'outside_window_count' => 0,

                    // القراءة الوحيدة المختارة بعد الوجبة.
                    'after_meal_glucose_count' =>
                        $afterReadings->count(),
                ];
            }
        )->values();

        // =====================================
        // 7. عدد الوجبات بحسب نوعها
        // =====================================

        $mealsByType = $meals
            ->groupBy('meal_type')
            ->map(function ($group, $type) {

                return [
                    'meal_type' => $type,
                    'count' => $group->count(),
                ];

            })
            ->values()
            ->all();

        // =====================================
        // 8. تحليل النتائج بحسب نوع الوجبة
        // =====================================

        $patternsByMealType = $this->analyzeMealTypes(
            $meals,
            $pairedComparisons
        );

        // =====================================
        // 9. تجهيز ملاحظات التحليل
        // =====================================

        $notes = [];

        if ($meals->isEmpty()) {

            $notes[] =
                'لا توجد وجبات مسجلة خلال الفترة المحددة.';
        }

        if ($pairedComparisons->isEmpty()) {

            $notes[] =
                'لا توجد وجبات تتوفر لها قراءتا ما قبل الوجبة وما بعدها ضمن الشروط الزمنية المحددة.';
        }

        if ($beforeMealReadings->isEmpty()) {

            $notes[] =
                'لا توجد قراءات قبل الوجبة ضمن الساعة السابقة للوجبات.';
        }

        if ($withinWindow->isEmpty()) {

            $notes[] =
                'لا توجد قراءات بعد الوجبة خلال أول 120 دقيقة من وقت تسجيل الوجبات.';
        }

        $notes[] =
            'تم تحديد موقع قراءات قبل الوجبة وبعدها حسب التوقيت الفعلي، دون الاعتماد على meal_id عند اختيار القراءة الأقرب للوجبة.';

        $notes[] =
            'تُختار أقرب قراءة واحدة فقط قبل كل وجبة ضمن الساعة السابقة، ولا تدخل القراءات الأخرى في تحليل الوجبات.';

        $notes[] =
            'تُختار أقرب قراءة واحدة فقط بعد كل وجبة، من وقت تسجيل الوجبة وحتى مرور 120 دقيقة. القراءات الأخرى تبقى مستقلة ولا تدخل في دائرة الوجبات.';

        $notes[] =
            'دائرة تحليل الوجبات تشمل فقط القراءة الأقرب قبل كل وجبة والقراءة الأقرب بعدها، وبحد أقصى قراءتين لكل وجبة.';

        $notes[] =
            'قراءات الصائم والعشوائي والقراءات خارج النطاق الزمني تبقى ضمن التحليل العام ولا تدخل دائرة الوجبات.';

        $notes[] =
            'المقارنة الزمنية توضح التغير بين القراءتين ولا تثبت أن الوجبة وحدها سببت التغير.';

        $notes[] =
            'تصنيف قراءات دائرة الوجبات: أقل من 70 منخفض، من 70 إلى 180 ضمن النطاق، وأكثر من 180 مرتفع (mg/dL). قرار تعديل العلاج للطبيب فقط.';

        // =====================================
        // 10. النتيجة النهائية
        // =====================================

        return [

            'child_id' => $child->child_id,

            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],

            'analysis_window' => [

                'before_meal_minutes' =>
                    self::BEFORE_MEAL_WINDOW,

                'after_meal_start_minutes' => 0,

                'after_meal_minutes' =>
                    self::AFTER_MEAL_MINUTES,

                // مفاتيح قديمة محفوظة للتوافق مع الواجهة.
                // يبدأ نطاق ما بعد الوجبة من الدقيقة صفر وينتهي عند 120.
                'start_minutes' => 0,

                'reference_end_minutes' =>
                    self::AFTER_MEAL_MINUTES,

                'grace_period_end_minutes' =>
                    self::AFTER_MEAL_MINUTES,

                'end_minutes' =>
                    self::AFTER_MEAL_MINUTES,

                'grace_period_enabled' => false,

                'linking_method' =>
                    'one_nearest_before_and_after_per_meal',

                'medical_approval' => false,
            ],

            'summary' => [

                'meals_count' => $meals->count(),

                // إجمالي القراءات الداخلة في دائرة تحليل الوجبات.
                'meal_analysis_readings_count' =>
                    $mealAnalysisCount,

                'meal_analysis_before_count' =>
                    $beforeMealReadings->count(),

                'meal_analysis_after_count' =>
                    $linkedCount,

                // عدد قراءات ما بعد الوجبة وحدها.
                'after_meal_glucose_count' =>
                    $linkedCount,

                // تصنيف الدائرة محسوب من قراءات قبل وبعد الوجبة معًا.
                'low_glucose_count' =>
                    $lowReadings->count(),

                'in_range_glucose_count' =>
                    $inRangeReadings->count(),

                'high_glucose_count' =>
                    $highReadings->count(),

                'low_glucose_percentage' =>
                    $percentage($lowReadings->count()),

                'in_range_glucose_percentage' =>
                    $percentage($inRangeReadings->count()),

                'high_glucose_percentage' =>
                    $percentage($highReadings->count()),

                'days_with_high_readings_count' =>
                    count($highReadingsByDay),

                'high_readings_by_day' =>
                    $highReadingsByDay,

                'glucose_thresholds' => [

                    'low_below' =>
                        self::LOW_GLUCOSE_THRESHOLD,

                    'in_range_from' =>
                        self::LOW_GLUCOSE_THRESHOLD,

                    'in_range_to' =>
                        self::HIGH_GLUCOSE_THRESHOLD,

                    'high_above' =>
                        self::HIGH_GLUCOSE_THRESHOLD,

                    'unit' => 'mg/dL',
                ],

                // الحقول القديمة محفوظة للتوافق.
                'linked_after_meal_readings_count' =>
                    $linkedCount,

                'before_meal_readings_count' =>
                    $beforeMealReadings->count(),

                'within_window_count' =>
                    $withinWindow->count(),

                'reference_window_count' =>
                    $referenceWindowReadings->count(),

                'grace_period_count' =>
                    $gracePeriodReadings->count(),

                'within_window_average' =>
                    $this->averageGlucose($withinWindow),

                'outside_window_count' =>
                    $outsideWindowReadings->count(),

                'early_count' => 0,

                'late_count' => 0,

                'before_meal_count' =>
                    $beforeMealReadings->count(),

                'complete_comparisons_count' =>
                    $pairedComparisons->count(),

                'average_glucose_difference' =>
                    $this->averageDifference(
                        $pairedComparisons
                    ),

                'increased_comparisons_count' =>
                    $pairedComparisons
                        ->where(
                            'change_direction',
                            'increase'
                        )
                        ->count(),

                'decreased_comparisons_count' =>
                    $pairedComparisons
                        ->where(
                            'change_direction',
                            'decrease'
                        )
                        ->count(),
            ],

            'meals_by_type' => $mealsByType,

            'meal_details' => $mealDetails->all(),

            'paired_before_after' =>
                $pairedComparisons->all(),

            'comparison_available' =>
                $pairedComparisons->isNotEmpty(),

            'after_meal_glucose_readings' =>
                $linkedAfterMealReadings->all(),

            'meal_analysis_readings' =>
                $mealAnalysisReadings->all(),

            'low_glucose_readings' =>
                $lowReadings->all(),

            'in_range_glucose_readings' =>
                $inRangeReadings->all(),

            'high_glucose_readings' =>
                $highReadings->all(),

            'within_window_readings' =>
                $withinWindow->all(),

            'before_meal_readings' =>
                $beforeMealReadings->all(),

            'outside_window_readings' =>
                $outsideWindowReadings->all(),

            'patterns_by_meal_type' =>
                $patternsByMealType,

            'notes' => $notes,
        ];
    }

    // =====================================
    // تصنيف قراءة السكر
    // =====================================

    private function glucoseCategory(float $glucose): string
    {
        if ($glucose < self::LOW_GLUCOSE_THRESHOLD) {
            return 'low';
        }

        if ($glucose > self::HIGH_GLUCOSE_THRESHOLD) {
            return 'high';
        }

        return 'in_range';
    }

    // =====================================
    // فك ترميز مكونات الوجبة
    // =====================================

    private function decodeIngredients($ingredients): array
    {
        if (is_array($ingredients)) {
            return $ingredients;
        }

        if ($ingredients === null || $ingredients === '') {
            return [];
        }

        if (is_string($ingredients)) {

            $decoded = json_decode($ingredients, true);

            if (
                json_last_error() === JSON_ERROR_NONE &&
                is_array($decoded)
            ) {
                return $decoded;
            }
        }

        return [];
    }

    // =====================================
    // البحث عن أقرب قراءة مناسبة للوجبة
    // =====================================

    private function findEligibleReadings(
        Collection $readings,
        Carbon $mealDateTime,
        int $minimumMinutes,
        int $maximumMinutes,
        string $requiredReadingType,
        array $usedReadingIds,
        Collection $meals
    ): Collection {

        return $readings
            ->filter(function ($reading) use (
                $mealDateTime,
                $minimumMinutes,
                $maximumMinutes,
                $requiredReadingType,
                $usedReadingIds,
                $meals
            ) {

                $readingId = (int) $reading->glucose_reading_id;

                // القراءة لا ترتبط بأكثر من وجبة.
                if (in_array($readingId, $usedReadingIds, true)) {
                    return false;
                }

                // قبل الوجبة: نسمح بنوعي قبل/بعد لأن موضع القراءة
                // الزمني هو الذي يحسم موقعها بالنسبة للوجبة.
                if ($requiredReadingType === self::BEFORE_MEAL_READING_TYPE) {
                    if (!in_array($reading->reading_type, [
                        self::BEFORE_MEAL_READING_TYPE,
                        self::AFTER_MEAL_READING_TYPE,
                    ], true)) {
                        return false;
                    }
                } elseif ($reading->reading_type !== $requiredReadingType) {
                    return false;
                }

                // بعد الوجبة: آخر وجبة سابقة فعلًا هي الوجبة المقصودة.
                // لا نربط القراءة بوجبة أقدم عندما توجد وجبة أحدث قبلها.
                if ($requiredReadingType === self::AFTER_MEAL_READING_TYPE) {
                    $previousMealDateTime = null;
                    foreach ($meals as $anotherMeal) {
                        $anotherTime = $this->combineDateAndTime(
                            $anotherMeal->meal_date,
                            $anotherMeal->meal_time
                        );
                        if ($anotherTime->lessThanOrEqualTo($reading->analysis_datetime)
                            && ($previousMealDateTime === null
                                || $anotherTime->greaterThan($previousMealDateTime))) {
                            $previousMealDateTime = $anotherTime;
                        }
                    }
                    if ($previousMealDateTime === null
                        || !$previousMealDateTime->equalTo($mealDateTime)) {
                        return false;
                    }
                }

                // ما بعد الوجبة يتطلب أن تكون الوجبة مسجلة في التطبيق.
                if (
                    $requiredReadingType === self::AFTER_MEAL_READING_TYPE &&
                    $reading->meal_status !== self::REGISTERED_MEAL_STATUS
                ) {
                    return false;
                }

                $differenceMinutes =
                    $mealDateTime->diffInSeconds(
                        $reading->analysis_datetime,
                        false
                    ) / 60;

                // عند نفس وقت الوجبة نعد القراءة بعد الوجبة فقط.
                if ($requiredReadingType === self::BEFORE_MEAL_READING_TYPE
                    && $differenceMinutes >= 0) {
                    return false;
                }

                return $differenceMinutes >= $minimumMinutes
                    && $differenceMinutes <= $maximumMinutes;
            })
            ->sortBy(function ($reading) use (
                $mealDateTime,
                $requiredReadingType
            ) {

                $differenceMinutes =
                    $mealDateTime->diffInSeconds(
                        $reading->analysis_datetime,
                        false
                    ) / 60;

                // في الجهتين نختار الأقرب إلى وقت الوجبة، لا نهاية الساعتين.
                return abs($differenceMinutes);
            })
            ->values();
    }

    // =====================================
    // تجهيز بيانات القراءة
    // =====================================

    private function formatReading(
        $reading,
        $meal,
        Carbon $mealDateTime,
        string $classification,
        ?string $timingCategory = null,
        ?string $classificationLabel = null
    ): array {

        $minutesDifference =
            $mealDateTime->diffInSeconds(
                $reading->analysis_datetime,
                false
            ) / 60;

        if ($classification === 'before_meal') {

            $classificationLabel =
                'قراءة قبل الوجبة خلال الساعة السابقة';

            $timingCategory = 'before_meal';

        } elseif ($classification === 'within_window') {

            $classificationLabel ??=
                'قراءة بعد الوجبة خلال أول ساعتين';

            $timingCategory ??= 'reference_window';
        }

        $glucoseCategory = $this->glucoseCategory(
            (float) $reading->glucose_level
        );

        $glucoseClassificationLabel = match ($glucoseCategory) {
            'low' => 'منخفض',
            'in_range' => 'ضمن النطاق',
            'high' => 'مرتفع',
        };

        return [

            'glucose_reading_id' =>
                $reading->glucose_reading_id,

            'meal_id' =>
                (int) $meal->meal_id,

            'meal_type' =>
                $meal->meal_type,

            'glucose_level' =>
                (float) $reading->glucose_level,

            'glucose_category' =>
                $glucoseCategory,

            'glucose_classification_label' =>
                $glucoseClassificationLabel,

            'reading_type' =>
                $reading->reading_type,

            'unit' =>
                $reading->unit,

            'meal_datetime' =>
                $mealDateTime->toDateTimeString(),

            'reading_datetime' =>
                $reading->analysis_datetime->toDateTimeString(),

            'minutes_after_meal' =>
                $minutesDifference >= 0
                    ? round($minutesDifference, 2)
                    : null,

            'minutes_before_meal' =>
                $minutesDifference < 0
                    ? round(abs($minutesDifference), 2)
                    : null,

            'classification' =>
                $classification,

            'classification_label' =>
                $classificationLabel,

            'timing_category' =>
                $timingCategory,

            'delay_minutes' => null,
        ];
    }

    // =====================================
    // دمج التاريخ والوقت
    // =====================================

    private function combineDateAndTime(
        $date,
        $time
    ): Carbon {

        $dateString = Carbon::parse($date)->toDateString();

        return Carbon::parse(
            $dateString . ' ' . (string) $time
        );
    }

    // =====================================
    // حساب متوسط السكر
    // =====================================

    private function averageGlucose(
        Collection $readings
    ): ?float {

        if ($readings->isEmpty()) {
            return null;
        }

        return round(
            $readings->avg(
                fn ($reading) =>
                    (float) $reading['glucose_level']
            ),
            2
        );
    }

    // =====================================
    // حساب متوسط الفرق بين القراءتين
    // =====================================

    private function averageDifference(
        Collection $comparisons
    ): ?float {

        if ($comparisons->isEmpty()) {
            return null;
        }

        return round(
            $comparisons->avg('glucose_difference'),
            2
        );
    }

    // =====================================
    // تحليل النتائج بحسب نوع الوجبة
    // =====================================

    private function analyzeMealTypes(
        Collection $meals,
        Collection $comparisons
    ): array {

        return $meals
            ->groupBy('meal_type')
            ->map(function ($group, $type) use ($comparisons) {

                $mealIds = $group->pluck('meal_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $typeComparisons = $comparisons
                    ->filter(
                        fn ($comparison) =>
                            in_array(
                                (int) $comparison['meal_id'],
                                $mealIds,
                                true
                            )
                    )
                    ->values();

                $differences = $typeComparisons
                    ->pluck('glucose_difference');

                return [

                    'meal_type' => $type,

                    'meals_count' => $group->count(),

                    'complete_comparisons_count' =>
                        $typeComparisons->count(),

                    'average_before_meal' =>
                        $typeComparisons->isEmpty()
                            ? null
                            : round(
                                $typeComparisons->avg(
                                    'before_reading.glucose_level'
                                ),
                                2
                            ),

                    'average_after_meal' =>
                        $typeComparisons->isEmpty()
                            ? null
                            : round(
                                $typeComparisons->avg(
                                    'after_reading.glucose_level'
                                ),
                                2
                            ),

                    'average_glucose_difference' =>
                        $differences->isEmpty()
                            ? null
                            : round($differences->avg(), 2),

                    'highest_glucose_difference' =>
                        $differences->isEmpty()
                            ? null
                            : round($differences->max(), 2),

                    'lowest_glucose_difference' =>
                        $differences->isEmpty()
                            ? null
                            : round($differences->min(), 2),

                    'increased_count' =>
                        $typeComparisons
                            ->where(
                                'change_direction',
                                'increase'
                            )
                            ->count(),

                    'decreased_count' =>
                        $typeComparisons
                            ->where(
                                'change_direction',
                                'decrease'
                            )
                            ->count(),
                ];
            })
            ->values()
            ->all();
    }
}
