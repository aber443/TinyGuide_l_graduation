<?php
namespace App\Services;

class TinyGuideAIService
{
    public function generate(array $analysis): array
    {
        $insights = [];
        $recommendations = [];

        // =====================================
        // 1. استخراج نتائج التحليل الفعلية
        // =====================================

        $glucose = $analysis['glucose'] ?? [];
        $mealAnalysis = $analysis['meal_analysis'] ?? [];

        $readings = $glucose['readings'] ?? [];
        $mealPatterns = $mealAnalysis['patterns_by_meal_type'] ?? [];

        if (!is_array($readings)) {
            $readings = [];
        }

        if (!is_array($mealPatterns)) {
            $mealPatterns = [];
        }

        // =====================================
        // 2. تصنيف القراءات
        // =====================================

        $highReadings = array_values(array_filter(
            $readings,
            fn ($reading) =>
                is_array($reading) &&
                ($reading['classification'] ?? null) === 'high'
        ));

        $lowReadings = array_values(array_filter(
            $readings,
            fn ($reading) =>
                is_array($reading) &&
                ($reading['classification'] ?? null) === 'low'
        ));

        // =====================================
        // 3. حساب الأيام المختلفة
        // =====================================

        $countDays = function (array $items): int {

            $days = [];

            foreach ($items as $item) {

                $date = $item['reading_date'] ?? null;

                if ($date !== null) {
                    $days[$date] = true;
                }
            }

            return count($days);
        };

        $highDays = $countDays($highReadings);
        $lowDays = $countDays($lowReadings);

        // =====================================
        // 4. اكتشاف ارتفاع السكر المتكرر
        // =====================================

        if (
            count($highReadings) >= 3 &&
            $highDays >= 2
        ) {

            $insights[] = [

                'key' => 'repeated_high_glucose',

                'type' => 'high',

                'title' => 'تكرار قراءات السكر المرتفعة',

                'description' =>
                    'اكتشف النظام تكرار قراءات السكر المرتفعة ' .
                    'خلال أيام مختلفة من الفترة المحددة.',

                'evidence' => [

                    'readings_count' =>
                        count($highReadings),

                    'days_count' => $highDays,
                ],

                'recommendation' =>
                    'راجعي سجل القراءات المرتفعة وتوقيت حدوثها، ' .
                    'وقارنيها بالوجبات والأنشطة المسجلة. ' .
                    'ناقشي النمط المتكرر مع الطبيب لمراجعة خطة المتابعة.',

                'priority' => 'high',
            ];

            $recommendations[] = [

                'related_to' => 'repeated_high_glucose',

                'priority' => 'high',

                'message' =>
                    'راجعي القراءات المرتفعة المتكررة مع الطبيب، ' .
                    'واحتفظي بتوقيتاتها لمساعدته في تقييم الحالة.',
            ];
        }

        // =====================================
        // 5. اكتشاف انخفاض السكر المتكرر
        // =====================================

        if (
            count($lowReadings) >= 2 &&
            $lowDays >= 2
        ) {

            $insights[] = [

                'key' => 'repeated_low_glucose',

                'type' => 'low',

                'title' => 'تكرار قراءات السكر المنخفضة',

                'description' =>
                    'اكتشف النظام وجود قراءات منخفضة ' .
                    'في أكثر من يوم خلال الفترة المحددة.',

                'evidence' => [

                    'readings_count' =>
                        count($lowReadings),

                    'days_count' => $lowDays,
                ],

                'recommendation' =>
                    'راجعي توقيت الانخفاضات والأنشطة والوجبات ' .
                    'المسجلة حولها، واتبعي خطة التعامل مع انخفاض ' .
                    'السكر المعتمدة من الطبيب.',

                'priority' => 'high',
            ];

            $recommendations[] = [

                'related_to' => 'repeated_low_glucose',

                'priority' => 'high',

                'message' =>
                    'احتفظي بسجل الانخفاضات وتوقيتها، ' .
                    'وراجعي تكرارها مع الطبيب.',
            ];
        }

        // =====================================
        // 6. اكتشاف الزيادة بعد أنواع الوجبات
        // =====================================

        $increasedMealTypes = [];

        foreach ($mealPatterns as $pattern) {

            if (!is_array($pattern)) {
                continue;
            }

            $comparisons = (int) (
                $pattern['complete_comparisons_count'] ?? 0
            );

            $increased = (int) (
                $pattern['increased_count'] ?? 0
            );

            $mealType = trim(
                (string) ($pattern['meal_type'] ?? '')
            );

            if (
                $comparisons < 3 ||
                $mealType === '' ||
                $increased < 0 ||
                $increased > $comparisons
            ) {
                continue;
            }

            $increasePercentage =
                ($increased / $comparisons) * 100;

            if ($increasePercentage < 60) {
                continue;
            }

            // عنوان مستقل لكل نوع وجبة

            $insights[] = [

                'key' => 'repeated_post_meal_increase',

                'type' => 'meal_pattern',

                'title' =>
                    "زيادة متكررة بعد وجبة {$mealType}",

                'description' =>
                    "لاحظ النظام تكرار ارتفاع القراءة بعد وجبة {$mealType} " .
                    'مقارنة بالقراءة السابقة لها في عدة مقارنات.',

                'evidence' => [

                    'meal_type' => $mealType,

                    'comparisons_count' => $comparisons,

                    'increased_count' => $increased,

                    'increase_percentage' =>
                        round($increasePercentage, 2),

                    'average_glucose_difference' =>
                        $pattern['average_glucose_difference'] ?? null,

                    'average_before_meal' =>
                        $pattern['average_before_meal'] ?? null,

                    'average_after_meal' =>
                        $pattern['average_after_meal'] ?? null,
                ],

                'recommendation' =>
                    "راجعي مكونات وجبات {$mealType} وكمياتها، " .
                    'وقارني السجلات المتكررة مع أخصائية التغذية. ' .
                    'هذه ملاحظة إحصائية ولا تثبت أن الوجبة سببت الزيادة.',

                'priority' => 'medium',
            ];

            // جمع أسماء الوجبات لمنع تكرار التوصية العامة

            if (!in_array(
                $mealType,
                $increasedMealTypes,
                true
            )) {
                $increasedMealTypes[] = $mealType;
            }
        }

        // =====================================
        // 7. توصية غذائية موحدة
        // =====================================

        if (!empty($increasedMealTypes)) {

            $mealNames = implode(
                ' و',
                $increasedMealTypes
            );

            $recommendations[] = [

                'related_to' =>
                    'repeated_post_meal_increase',

                'priority' => 'medium',

                'message' =>
                    "لوحظ تكرار ارتفاع القراءات بعد وجبات {$mealNames}. " .
                    'راجعي مكونات هذه الوجبات وكمياتها مع أخصائية التغذية، ' .
                    'واحتفظي بالقراءات للمقارنة.',
            ];
        }

        // =====================================
        // 8. إزالة التوصيات المكررة
        // =====================================

        $uniqueRecommendations = [];
        $seenRecommendations = [];

        foreach ($recommendations as $recommendation) {

            $key = $recommendation['related_to'] ?? '';

            if (isset($seenRecommendations[$key])) {
                continue;
            }

            $seenRecommendations[$key] = true;

            $uniqueRecommendations[] = $recommendation;
        }

        $recommendations = $uniqueRecommendations;

        // =====================================
        // 9. تحديد حالة التحليل
        // =====================================

        $totalReadings = count($readings);

        if (
            $totalReadings < 3 &&
            empty($insights)
        ) {

            $status = 'insufficient_data';

            $summaryMessage =
                'البيانات المسجلة غير كافية لاكتشاف الأنماط المتكررة.';

        } elseif (empty($insights)) {

            $status = 'no_repeated_pattern';

            $summaryMessage =
                'لم يتم اكتشاف نمط متكرر وفق شروط التحليل الحالية.';

        } else {

            $status = 'patterns_detected';

            $summaryMessage =
                'تم اكتشاف أنماط تستحق المراجعة في بيانات الطفل.';
        }

        // =====================================
        // 10. النتيجة النهائية
        // =====================================

        return [

            'success' => true,

            'status' => $status,

            'summary_message' => $summaryMessage,

            'period' => $analysis['period'] ?? null,

            'summary' => [

                'total_readings' => $totalReadings,

                'high_readings' =>
                    count($highReadings),

                'low_readings' =>
                    count($lowReadings),

                'high_days' => $highDays,

                'low_days' => $lowDays,

                'detected_patterns' =>
                    count($insights),
            ],

            'insights' => $insights,

            'recommendations' => $recommendations,

            'disclaimer' =>
                'النتائج إرشادية وإحصائية مبنية على البيانات المسجلة، ' .
                'ولا تمثل تشخيصاً طبياً أو بديلاً عن الطبيب. ' .
                'لا تستخدم لتعديل جرعات الأدوية أو الإنسولين.',
        ];
    }
}
