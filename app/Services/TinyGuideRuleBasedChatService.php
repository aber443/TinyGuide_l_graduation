<?php
namespace App\Services;

class TinyGuideRuleBasedChatService
{
    public function answer(string $question, array $analysis, array $aiAnalysis, array $activities = []): ?string
    {
        $q = $this->normalize($question);
        $patterns = $analysis['meal_analysis']['patterns_by_meal_type'] ?? [];
        $insights = $aiAnalysis['insights'] ?? [];

        if ($this->containsAny($q, ['جرعة','كم وحدة','كم انسولين','اوقف الدواء','ازيد الانسولين','اغير الجرعه'])) {
            return 'لا يستطيع المساعد تحديد جرعة الدواء أو الإنسولين أو تعديلها. اتبع خطة الطفل العلاجية وتواصل مع الفريق الطبي.';
        }
        if ($this->containsAny($q, ['اغماء','فاقد الوعي','تشنج','لا يستطيع البلع','ما يقدر يبلع'])) {
            return 'هذه حالة قد تكون طارئة. اطلب المساعدة الطبية فوراً واتبع خطة الطوارئ الخاصة بالطفل. لا تعطِ طعاماً أو شراباً بالفم لطفل فاقد الوعي أو غير قادر على البلع.';
        }
        if ($this->containsAny($q, ['بيانات ناقص','سجلات ناقص','اكتمال','نقص التسجيل','ايام بدون','ايام لم','قراءه مكرر','قراءات مكرر','وجبات بدون','وجبات بلا','جوده البيانات','راجع السجلات','فحص البيانات','متابعه ناقص'])) {
            return $this->checkRecords($analysis, $aiAnalysis);
        }
        // Educational questions: specific topics before broad keyword matches.
        if ($this->containsAny($q, ['ملصق غذائي','الملصق الغذائي','البطاقه الغذائيه','جدول القيم الغذائيه','المعلومات الغذائيه'])) {
            return "لقراءة الملصق الغذائي:\n1. تحقق من حجم الحصة وعدد الحصص في العبوة.\n2. ابحث عن إجمالي الكربوهيدرات، وليس السكريات فقط.\n3. راجع الألياف والسكريات المضافة.\nمثال توضيحي: إذا كانت الحصة تحتوي على 15 غراماً من الكربوهيدرات وتناول الطفل حصتين، يصبح الإجمالي 30 غراماً. اتبع خطة الطفل لحساب الكربوهيدرات.";
        }
        if ($this->containsAny($q, ['سكر طبيعي','السكر الطبيعي','سكر مضاف','السكر المضاف','السكريات المضافه'])) {
            return "السكر الطبيعي يوجد في أغذية مثل الفاكهة والحليب، أما السكر المضاف فيُضاف أثناء التصنيع أو التحضير. كلاهما قد يؤثر في سكر الدم. الفاكهة الكاملة توفر أليافاً بخلاف كثير من المشروبات المحلاة. المهم حساب إجمالي الكربوهيدرات والحصة وفق خطة الطفل.";
        }
        if ($this->containsAny($q, ['الياف','الالياف'])) {
            return "الألياف جزء من الأغذية النباتية، وبعض أنواعها تساعد على إبطاء الهضم وامتصاص الكربوهيدرات، مما قد يجعل ارتفاع السكر أكثر تدريجاً. توجد في الشوفان والبقوليات والخضروات والفاكهة الكاملة. لا تمنع ارتفاع السكر تماماً ولا تعالج ارتفاعه بدلاً من العلاج الموصوف.";
        }
        if ($this->containsAny($q, ['كربوهيدرات','كاربوهيدرات','كاربوهدرات','كارب'])) {
            return "الكربوهيدرات تشمل النشويات والسكريات والألياف. من مصادرها الخبز والأرز والمعكرونة والبطاطس والبقوليات والفواكه والحليب والحلويات. تختلف الكمية بين الأطعمة والحصص. لمعرفة كمية الكربوهيدرات في منتج معبأ، راجع إجمالي الكربوهيدرات وحجم الحصة في الملصق الغذائي.";
        }
        if ($this->containsAny($q, ['علامات','اعراض','كيف اعرف']) && $this->containsAny($q, ['انخفاض','هبوط','منخفض','نزل السكر'])) {
            return "من العلامات المحتملة لانخفاض السكر: التعرق، الرجفة، الجوع، الشحوب، الدوخة وتغير السلوك أو التركيز. قد تختلف الأعراض بين الأطفال أو لا تظهر. تحقق من قراءة السكر واتبع خطة الطفل لعلاج الانخفاض. إذا فقد الطفل وعيه أو لم يستطع البلع، لا تعطِه شيئاً بالفم واطلب المساعدة الطبية فوراً.";
        }
        if ($this->containsAny($q, ['قبل الوجبه','قبل الاكل','قبل الطعام']) && $this->containsAny($q, ['بعد الوجبه','بعدها','بعد الاكل','بعد الطعام']) && !$this->containsAny($q, ['طفلي','سجلات','الغداء','العشاء','الافطار'])) {
            return "قراءة ما قبل الوجبة توضح مستوى السكر قبل تناول الطعام، وقراءة ما بعد الوجبة تساعد في متابعة تغيره بعد تناول الطعام. يتأثر الفرق بالوجبة والنشاط والإنسولين وعوامل أخرى. توقيت القياس والأهداف المناسبة يحددها الفريق الطبي للطفل.";
        }
        // Nutrition comes before generic comparison and glucose classification.
        if ($this->containsAny($q, ['فاكهه','فواكه']) && $this->containsAny($q, ['عصير','عصائر'])) {
            return "الفاكهة الكاملة تحتوي عادةً على ألياف أكثر من العصير، مما يساعد على إبطاء امتصاص الكربوهيدرات. العصير قد يرفع السكر بسرعة حتى دون إضافة السكر.\n\nاختر الكمية المناسبة حسب خطة الطفل، ولا تعتبر الفاكهة خالية من الكربوهيدرات.";
        }
        if ($this->containsAny($q, ['هبوط','انخفاض السكر','السكر منخفض','نزل السكر']) && $this->containsAny($q, ['اكل','اطعمه','اشرب','عصير','اعمل','اسوي','تعامل','علاج','ماذا','كيف'])) {
            return 'اتبع خطة علاج انخفاض السكر التي حددها الفريق الطبي للطفل. قد تتضمن مصدراً سريعاً للجلوكوز مثل أقراص الجلوكوز أو العصير بكمية محددة في الخطة، ثم إعادة القياس. إذا كان الطفل فاقد الوعي أو لا يستطيع البلع، لا تعطِه شيئاً بالفم واطلب المساعدة الطبية فوراً.';
        }
        if ($this->containsAny($q, ['مدرسه','فسحه','لانش بوكس'])) {
            return "من خيارات الوجبة المدرسية: ساندويتش خبز كامل مع جبن أو بيض، وخضروات، وحصة فاكهة وماء.\n\nتُحدد الكميات والكربوهيدرات حسب خطة الطفل، ويجب توفير مستلزمات التعامل مع انخفاض السكر حسب تعليمات الفريق الطبي.";
        }
        if ($this->containsAny($q, ['حلويات','شوكولات','كيك','بسكويت','ايس كريم'])) {
            return "ليس ضرورياً منع الحلويات منعاً تاماً. يمكن تنظيم حصتها وحساب الكربوهيدرات وفق خطة الطفل الغذائية والعلاجية.\n\nالحلويات قد ترفع السكر، ويختلف التأثير باختلاف الكمية والمكونات. لا تعدّل جرعة الإنسولين اعتماداً على رد المساعد.";
        }
        if ($this->containsAny($q, ['مشروبات','مشروب','يشرب','اشرب','عصائر','عصير','غازيه'])) {
            return "الماء هو الخيار الأساسي للشرب. ويمكن اختيار مشروبات غير محلاة وفق عمر الطفل وخطته الغذائية.\n\nالحليب يحتوي على كربوهيدرات تُحسب ضمن الخطة. العصائر الطبيعية والمحلاة والمشروبات الغازية السكرية قد ترفع السكر بسرعة. وقد يُستخدم العصير لعلاج الانخفاض وفق خطة الطفل.";
        }
        if ($this->containsAny($q, ['اطعمه','اكلات','اكل','غذاء','غذائي','خضار','بقوليات','نشويات','رز','ارز','خبز','فاكهه','فواكه'])) {
            if ($this->containsAny($q, ['ترفع','يرفع','ارتفاع','يزيد','تزيد'])) {
                return "الأطعمة الغنية بالكربوهيدرات قد ترفع السكر، مثل الأرز والخبز والبطاطس والحلويات والعصائر. ويختلف التأثير حسب الكمية وطريقة التحضير وباقي مكونات الوجبة.\n\nمن البدائل: الفاكهة الكاملة بدلاً من العصير، والماء بدلاً من المشروبات المحلاة، والحبوب الكاملة بدلاً من بعض الحبوب المكررة. لا يلزم منع جميع هذه الأطعمة؛ المهم اتباع خطة الطفل.";
            }
            return "من الخيارات الغذائية: الخضروات والبقوليات والحبوب الكاملة والبروتينات مثل البيض والدجاج، مع حصص مناسبة من الفاكهة.\n\nالألياف قد تساعد على إبطاء امتصاص الكربوهيدرات، لكن لا يوجد طعام يعالج ارتفاع السكر بدلاً من العلاج الموصوف. تُحدد الكميات حسب خطة الطفل.";
        }
        if ($this->containsAny($q, ['الفرق','قارن','مقارنه','لماذا يرتفع','ليش يرتفع','اكثر من'])) {
            $selected = [];
            foreach ($patterns as $pattern) {
                $name = $this->normalize($pattern['meal_type'] ?? '');
                if ($name !== '' && mb_strpos($q, $name) !== false) $selected[] = $pattern;
            }
            if (count($selected) >= 2) return $this->compareMeals($selected[0], $selected[1]);
            if ($this->containsAny($q, ['وجبات','وجبه'])) {
                $valid = array_values(array_filter($patterns, fn($p) => (int)($p['complete_comparisons_count'] ?? 0) > 0));
                usort($valid, fn($a,$b) => (float)($b['average_glucose_difference'] ?? 0) <=> (float)($a['average_glucose_difference'] ?? 0));
                if (count($valid) >= 2) return $this->compareMeals($valid[0], $valid[1]);
            }
        }
        if ($this->containsAny($q, ['الانماط','النمط','اكتشف','ماذا لاحظ','ماذا وجدت','نتائج التحليل'])) {
            if (!$insights) return 'لم يكتشف النظام أنماطاً متكررة وفق شروط التحليل في الفترة المحددة.';
            $answer = "نتائج تحليل سجلات الطفل:\n\n";
            foreach ($insights as $i) $answer .= '• '.($i['title'] ?? 'نمط مكتشف')."\n".($i['description'] ?? '')."\n\n";
            return $answer.'هذه نتائج إحصائية وليست تشخيصاً طبياً.';
        }
        if ($this->containsAny($q, ['النشاط','الانشطه','الرياضه','المشي'])) {
            if (!$activities) return 'لا توجد أنشطة مسجلة خلال الفترة المحددة.';
            $answer = "الأنشطة المسجلة خلال الفترة:\n";
            foreach (array_slice($activities,0,10) as $a) $answer .= "\n• ".($a['activity_name'] ?? 'نشاط'). '، المدة: '.($a['duration'] ?? 'غير محددة').'، الشدة: '.($a['intensity'] ?? 'غير محددة').'، التاريخ: '.substr((string)($a['activity_date'] ?? ''),0,10);
            return $answer."\n\nهذه سجلات أنشطة وليست دليلاً على سبب تغير السكر.";
        }
        if ($this->containsAny($q, ['منخفض','مرتفع','تصنيف السكر','ضمن النطاق'])) {
            return "تصنيف TinyGuide بوحدة mg/dL:\n• أقل من 70: منخفض.\n• من 70 إلى 180: ضمن النطاق.\n• أكثر من 180: مرتفع.\nالأهداف الفردية يحددها الطبيب.";
        }
        if ($this->containsAny($q, ['مرحبا','السلام عليكم','اهلا','هلا'])) return 'مرحباً! يمكنك سؤالي عن الأطعمة والمشروبات أو فحص اكتمال سجلات طفلك.';
        return 'لم أتمكن من تحديد موضوع سؤالك. جرّب سؤالي عن الأطعمة التي ترفع السكر، المشروبات المناسبة، أو فحص البيانات الناقصة والمكررة. لا أقدم تشخيصاً أو جرعات علاجية.';
    }

    private function checkRecords(array $analysis, array $aiAnalysis): string
    {
        $readings = $analysis['glucose']['readings'] ?? null;
        if (!is_array($readings)) return 'لم تتوفر تفاصيل قراءات السكر اللازمة لفحص جودة السجلات.';
        $days = []; $seen = []; $duplicates = 0; $dated = 0; $checked = 0;
        foreach ($readings as $r) {
            $date = substr((string)($r['reading_date'] ?? ''), 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) continue;
            $days[$date] = true; $dated++;
            $time = $r['reading_time'] ?? null;
            $value = $r['glucose_level'] ?? null;
            $type = $r['reading_type'] ?? null;
            if ($time === null || $value === null || $type === null || !is_numeric($value) || $time === '') continue;
            $checked++;
            $key = json_encode([$date,(string)$time,(float)$value,(string)$type]);
            if (isset($seen[$key])) $duplicates++; else $seen[$key] = true;
        }
        $answer = "فحص اكتمال سجلات السكر:\n\n• عدد الأيام التي تحتوي على قراءات: ".count($days).".\n";
        $period = $aiAnalysis['period'] ?? $analysis['period'] ?? [];
        $start = $period['start_date'] ?? $period['start'] ?? null;
        $end = $period['end_date'] ?? $period['end'] ?? null;
        if (is_string($start) && is_string($end) && $dated === count($readings)) {
            try {
                $from = new \DateTimeImmutable($start); $to = new \DateTimeImmutable($end);
                $total = (int)$from->diff($to)->format('%r%a') + 1;
                if ($total > 0 && $total <= 3660) {
                    $missing = [];
                    for ($d=$from; $d <= $to; $d=$d->modify('+1 day')) if (!isset($days[$d->format('Y-m-d')])) $missing[] = $d->format('Y-m-d');
                    $answer .= '• أيام بلا قراءات مسجلة: '.count($missing)." من {$total} يوماً.\n";
                    if ($missing) $answer .= 'تواريخ للمراجعة: '.implode('، ', array_slice($missing,0,7)).(count($missing)>7?' وغيرها':'').".\n";
                }
            } catch (\Exception $e) { /* unavailable period */ }
        }
        if ($checked > 0) $answer .= '• سجلات مكررة محتملة: '.$duplicates." (من {$checked} قراءة قابلة للفحص).\n";
        else $answer .= "• لا تتوفر تفاصيل كافية للتحقق من التكرار.\n";
        $answer .= "\nراجع التواريخ والسجلات المحتملة قبل تعديلها؛ عدم وجود تسجيل لا يعني أن القياس لم يحدث. لا يحذف النظام أي سجل تلقائياً.";
        return $answer;
    }

    private function compareMeals(array $first, array $second): string
    {
        $answer = "مقارنة الوجبات من السجلات:\n\n";
        foreach ([$first,$second] as $p) {
            $count = (int)($p['complete_comparisons_count'] ?? 0);
            if ($count < 1 || !isset($p['average_before_meal'],$p['average_after_meal'],$p['average_glucose_difference'])) return 'لا توجد مقارنات مكتملة كافية بين الوجبتين.';
            $percent = round(100*(int)($p['increased_count'] ?? 0)/$count,2);
            $answer .= ($p['meal_type'] ?? 'وجبة').":\nمتوسط قبل الوجبة: ".$p['average_before_meal']." mg/dL\nمتوسط بعدها: ".$p['average_after_meal']." mg/dL\nمتوسط التغير: ".$p['average_glucose_difference']." mg/dL\nتكرار الزيادة: {$percent}%\n\n";
        }
        return $answer.'الزيادة لا تعني بالضرورة ارتفاعاً خارج النطاق، والمقارنة لا تثبت السبب.';
    }
    private function normalize(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u','',$s) ?? $s;
        return strtr($s,['أ'=>'ا','إ'=>'ا','آ'=>'ا','ة'=>'ه','ى'=>'ي']);
    }
    private function containsAny(string $q, array $words): bool
    {
        foreach ($words as $word) if (mb_strpos($q,$this->normalize($word)) !== false) return true;
        return false;
    }
}
