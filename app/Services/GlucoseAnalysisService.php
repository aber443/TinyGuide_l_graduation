<?php
namespace App\Services;

use App\Models\Child;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GlucoseAnalysisService
{
    /**
     * تحليل جميع قراءات السكر.
     *
     * جميع أنواع القراءات تدخل في التحليل العام
     * باستخدام النطاق المعتمد من الدكتورة.
     */

    public function analyze(
        Collection $readings,
        ?Child $child = null
    ): array {

        // =====================================
        // ترتيب القراءات حسب التاريخ والوقت
        // =====================================

        $readings = $readings->sortBy(
            fn ($reading) => Carbon::parse(
                Carbon::parse($reading->reading_date)->format('Y-m-d')
                . ' '
                . $reading->reading_time
            )->timestamp
        )->values();

        // الاحتفاظ بنوع السكري للتوافق مع النتائج السابقة.
        $diabetesType = $child?->diabetes_type;

        // =====================================
        // النطاق المعتمد لجميع القراءات
        // =====================================

        $min = 70;
        $max = 180;

        // =====================================
        // تصنيف جميع القراءات
        // =====================================

        $classifiedReadings = $readings->map(
            function ($reading) use ($min, $max) {

                $value = (float) $reading->glucose_level;

                $readingType = $reading->reading_type;

                if ($value < $min) {

                    $classification = 'low';

                } elseif ($value > $max) {

                    $classification = 'high';

                } else {

                    $classification = 'in_range';
                }

                return [

                    'glucose_reading_id' =>
                        $reading->glucose_reading_id,

                    'reading_type' => $readingType,

                    'glucose_level' => $value,

                    'reading_date' => Carbon::parse(
                        $reading->reading_date
                    )->format('Y-m-d'),

                    'reading_time' => $reading->reading_time,

                    'classification' => $classification,

                    'reference_min' => $min,

                    'reference_max' => $max,
                ];
            }
        )->values();

        // =====================================
        // حساب الإحصائيات العامة
        // =====================================

        $values = $readings->pluck('glucose_level')
            ->map(fn ($value) => (float) $value);

        $count = $values->count();

        // عدد القراءات المنخفضة
        $low = $classifiedReadings
            ->where('classification', 'low')
            ->count();

        // عدد القراءات ضمن النطاق
        $inRange = $classifiedReadings
            ->where('classification', 'in_range')
            ->count();

        // عدد القراءات المرتفعة
        $high = $classifiedReadings
            ->where('classification', 'high')
            ->count();

        // جميع القراءات أصبحت مصنفة
        $unclassified = 0;

        // جميع القراءات تدخل في حساب النسب
        $classifiedCount = $count;

        // =====================================
        // حساب النسب المئوية
        // =====================================

        $percent = function (int $value) use ($classifiedCount) {

            return $classifiedCount === 0
                ? 0
                : round(
                    ($value / $classifiedCount) * 100,
                    2
                );
        };

        // =====================================
        // القراءات المرتفعة جدًا
        // =====================================

        $markedHigh = $classifiedReadings
            ->filter(
                fn ($reading) =>
                    $reading['classification'] === 'high' &&
                    $reading['glucose_level'] >= 250
            )
            ->count();

        // =====================================
        // الاتجاه اليومي
        // =====================================

        $dailyTrend = $this->buildTrend(
            $readings,
            'Y-m-d'
        );

        // =====================================
        // الاتجاه الأسبوعي
        // =====================================

        $weeklyTrend = $this->buildTrend(
            $readings,
            'o-\WW'
        );

        // =====================================
        // الاتجاه الشهري
        // =====================================

        $monthlyTrend = $this->buildTrend(
            $readings,
            'Y-m'
        );

        // =====================================
        // الإحصائيات حسب نوع القراءة
        // =====================================

        $byType = $classifiedReadings
            ->groupBy('reading_type')
            ->map(function ($group, $type) {

                $groupCount = $group->count();

                $lowCount = $group
                    ->where('classification', 'low')
                    ->count();

                $inRangeCount = $group
                    ->where('classification', 'in_range')
                    ->count();

                $highCount = $group
                    ->where('classification', 'high')
                    ->count();

                $percentForType = function (int $value) use ($groupCount) {

                    return $groupCount === 0
                        ? 0
                        : round(
                            ($value / $groupCount) * 100,
                            2
                        );
                };

                return [

                    'type' => $type,

                    'count' => $groupCount,

                    'average' => round(
                        (float) $group->avg('glucose_level'),
                        2
                    ),

                    'classified_count' => $groupCount,

                    'unclassified_count' => 0,

                    'classification' => [

                        'low' => [
                            'count' => $lowCount,
                            'percentage' => $percentForType($lowCount),
                        ],

                        'in_range' => [
                            'count' => $inRangeCount,
                            'percentage' => $percentForType($inRangeCount),
                        ],

                        'high' => [
                            'count' => $highCount,
                            'percentage' => $percentForType($highCount),
                        ],
                    ],
                ];
            })
            ->values()
            ->all();

        // =====================================
        // النتيجة النهائية
        // =====================================

        return [

            'unit' => 'mg/dL',

            'diabetes_type' => $diabetesType,

            // إجمالي جميع القراءات
            'count' => $count,

            // متوسط جميع القراءات
            'average' => $count === 0
                ? null
                : round((float) $values->avg(), 2),

            // أعلى قراءة
            'highest' => $count === 0
                ? null
                : $values->max(),

            // أقل قراءة
            'lowest' => $count === 0
                ? null
                : $values->min(),

            // الاتجاهات الزمنية
            'daily_trend' => $dailyTrend,

            'weekly_trend' => $weeklyTrend,

            'monthly_trend' => $monthlyTrend,

            // الإحصائيات حسب نوع القراءة
            'by_reading_type' => $byType,

            // أعداد التصنيف
            'classified_count' => $classifiedCount,

            'unclassified_count' => $unclassified,

            // جميع القراءات بالتفاصيل
            'readings' => $classifiedReadings->all(),

            // توزيع التصنيفات
            'classification' => [

                'low' => [
                    'count' => $low,
                    'percentage' => $percent($low),
                ],

                'in_range' => [
                    'count' => $inRange,
                    'percentage' => $percent($inRange),
                ],

                'high' => [
                    'count' => $high,
                    'percentage' => $percent($high),
                ],

                // فئة فرعية من المرتفع
                'marked_high' => [
                    'count' => $markedHigh,
                    'percentage' => $percent($markedHigh),
                ],

                // الاحتفاظ بالمفتاح للتوافق مع الواجهة
                'unclassified' => [
                    'count' => $unclassified,
                    'percentage' => $count === 0
                        ? 0
                        : round(
                            ($unclassified / $count) * 100,
                            2
                        ),
                ],
            ],
        ];
    }

    /**
     * بناء الاتجاه اليومي والأسبوعي والشهري.
     */

    private function buildTrend(
        Collection $readings,
        string $format
    ): array {

        return $readings
            ->groupBy(function ($reading) use ($format) {

                return Carbon::parse(
                    $reading->reading_date
                )->format($format);
            })
            ->map(function ($group, $period) {

                return [

                    'period' => $period,

                    'average' => round(
                        (float) $group->avg('glucose_level'),
                        2
                    ),

                    'count' => $group->count(),
                ];
            })
            ->values()
            ->all();
    }
}
