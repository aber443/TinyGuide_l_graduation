<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إضافة إرشاد جديد | TinyGuide</title>

    <link rel="stylesheet" href="{{ asset('css/admin-layout.css') }}">

    <style>
        .tg-guidance-create {
            min-height: 100vh;
            min-width: 0;
            background: #ffffff;
            color: #173d4b;
            font-family: Arial, sans-serif;
        }

        .tg-guidance-create * {
            box-sizing: border-box;
        }

        .guidance-create-content {
            padding: clamp(16px, 2vw, 26px);
        }

        /* رأس الصفحة */
        .guidance-create-header {
            min-height: 86px;
            padding: 18px 22px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            border: 1.5px solid #a8d3d0;
            border-radius: 15px;
            background: linear-gradient(110deg, #f8fcfc, #edf8f7);
        }

        .guidance-create-heading {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .guidance-create-icon {
            width: 52px;
            height: 52px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 12px;
            background: #159e9a;
            color: white;
            font-size: 26px;
        }

        .guidance-create-heading h1 {
            margin: 0;
            font-size: 24px;
            color: #173d4b;
        }

        .guidance-create-heading p {
            margin: 7px 0 0;
            color: #607d87;
            font-size: 13px;
        }

        .guidance-back {
            padding: 11px 16px;
            border: 1.5px solid #a8d3d0;
            border-radius: 9px;
            background: #ffffff;
            color: #176d70;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .guidance-back:hover {
            background: #edf8f7;
        }

        /* النموذج */
        .guidance-form-panel {
            padding: 25px;
            border: 1.5px solid #a8d3d0;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 2px 5px #1a4f580a;
        }

        .guidance-form-title {
            margin: 0 0 8px;
            color: #173d4b;
            font-size: 18px;
        }

        .guidance-form-subtitle {
            margin: 0 0 25px;
            color: #78909a;
            font-size: 13px;
            line-height: 1.9;
        }

        .guidance-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .guidance-field {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .guidance-field.full {
            grid-column: 1 / -1;
        }

        .guidance-field label {
            color: #365966;
            font-size: 13px;
            font-weight: 700;
        }

        .guidance-field input,
        .guidance-field textarea,
        .guidance-field select {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #a8d3d0;
            border-radius: 9px;
            outline: none;
            background: #ffffff;
            color: #173d4b;
            font-family: inherit;
            font-size: 13px;
        }

        .guidance-field textarea {
            min-height: 105px;
            resize: vertical;
            line-height: 1.9;
        }

        .guidance-field input:focus,
        .guidance-field textarea:focus,
        .guidance-field select:focus {
            border-color: #159e9a;
            box-shadow: 0 0 0 3px #159e9a16;
        }

        .guidance-help {
            color: #78909a;
            font-size: 12px;
            line-height: 1.8;
        }

        .guidance-error {
            color: #c0392b;
            font-size: 12px;
            line-height: 1.8;
        }

        .guidance-required {
            color: #d95c5c;
        }

        /* خطوات الإرشاد */
        .guidance-details-section {
            margin-top: 25px;
            padding: 20px;
            border: 1.5px solid #a8d3d0;
            border-radius: 12px;
            background: #f8fcfc;
        }

        .guidance-details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .guidance-details-header h3 {
            margin: 0;
            color: #173d4b;
            font-size: 15px;
        }

        .guidance-add-detail {
            padding: 9px 14px;
            border: 1.5px solid #8fc9c5;
            border-radius: 8px;
            background: #eaf8f7;
            color: #147e7b;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .guidance-detail-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .guidance-detail-number {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border: 1px solid #a8d3d0;
            border-radius: 8px;
            background: #e3f5f3;
            color: #159e9a;
            font-size: 12px;
            font-weight: 700;
        }

        .guidance-detail-input {
            width: 100%;
            min-width: 0;
            padding: 12px 14px;
            border: 1.5px solid #a8d3d0;
            border-radius: 9px;
            background: #ffffff;
            color: #173d4b;
            font-family: inherit;
            font-size: 13px;
        }

        .guidance-detail-input:focus {
            outline: none;
            border-color: #159e9a;
            box-shadow: 0 0 0 3px #159e9a16;
        }

        .guidance-remove-detail {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border: 1.5px solid #e8baba;
            border-radius: 8px;
            background: #fff2f2;
            color: #c0392b;
            font-size: 18px;
            cursor: pointer;
        }

        /* اختيار اللون */
        .guidance-color-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .guidance-color-wrapper input[type="color"] {
            width: 58px;
            height: 45px;
            padding: 5px;
            cursor: pointer;
        }

        .guidance-color-value {
            color: #607d87;
            font-size: 13px;
            direction: ltr;
        }

        /* الأزرار */
        .guidance-form-actions {
            display: flex;
            justify-content: flex-start;
            gap: 12px;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1.5px solid #a8d3d0;
        }

        .guidance-save-button {
            min-height: 44px;
            padding: 12px 25px;
            border: 1.5px solid #118783;
            border-radius: 9px;
            background: #159e9a;
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .guidance-save-button:hover {
            background: #118783;
        }

        .guidance-cancel-button {
            min-height: 44px;
            padding: 12px 25px;
            border: 1.5px solid #a8d3d0;
            border-radius: 9px;
            background: #ffffff;
            color: #496571;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .guidance-cancel-button:hover {
            background: #f3f8f8;
        }

        .guidance-alert {
            margin-bottom: 20px;
            padding: 14px 18px;
            border: 1.5px solid #e8baba;
            border-radius: 10px;
            background: #fff3f3;
            color: #a93226;
            font-size: 13px;
            line-height: 1.9;
        }

        @media (max-width: 760px) {
            .guidance-create-header {
                flex-direction: column;
                align-items: stretch;
            }

            .guidance-form-grid {
                grid-template-columns: 1fr;
            }

            .guidance-form-panel {
                padding: 16px;
            }

            .guidance-details-header {
                flex-direction: column;
                align-items: stretch;
            }

            .guidance-form-actions {
                flex-direction: column;
            }

            .guidance-save-button,
            .guidance-cancel-button {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    @include('partials.admin-sidebar')

    <main class="main-content tg-guidance-create">

        <div class="guidance-create-content">

            <!-- رأس الصفحة -->
            <div class="guidance-create-header">

                <div class="guidance-create-heading">

                    <div class="guidance-create-icon">
                        📖
                    </div>

                    <div>
                        <h1>إضافة إرشاد جديد</h1>
                        <p>إنشاء إرشاد جديد في دليل استخدام TinyGuide</p>
                    </div>

                </div>

                <a
                    href="{{ route('admin.guidance.index') }}"
                    class="guidance-back"
                >
                    ← العودة إلى الإرشادات
                </a>

            </div>

            <!-- أخطاء التحقق -->
            @if($errors->any())
                <div class="guidance-alert">
                    <strong>يرجى تصحيح الأخطاء التالية:</strong>

                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- نموذج إضافة إرشاد -->
            <section class="guidance-form-panel">

                <h2 class="guidance-form-title">
                    بيانات الإرشاد
                </h2>

                <p class="guidance-form-subtitle">
                    أدخلي المعلومات التي ستظهر للمستخدم
                    داخل دليل استخدام التطبيق.
                </p>

                <form
                    method="POST"
                    action="{{ route('admin.guidance.store') }}"
                    id="guidanceCreateForm"
                >

                    @csrf

                    <div class="guidance-form-grid">

                        <!-- عنوان الإرشاد -->
                        <div class="guidance-field full">

                            <label for="title">
                                عنوان الإرشاد
                                <span class="guidance-required">*</span>
                            </label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                value="{{ old('title') }}"
                                maxlength="255"
                                placeholder="مثال: كيف تشارك متابعة طفلك؟"
                                required
                            >

                            @error('title')
                                <span class="guidance-error">{{ $message }}</span>
                            @enderror

                        </div>

                        <!-- وصف الإرشاد -->
                        <div class="guidance-field full">

                            <label for="description">
                                وصف الإرشاد
                                <span class="guidance-required">*</span>
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                maxlength="2000"
                                placeholder="اكتبي وصفًا مختصرًا للميزة..."
                                required
                            >{{ old('description') }}</textarea>

                            @error('description')
                                <span class="guidance-error">{{ $message }}</span>
                            @enderror

                        </div>

                        <!-- اختيار الأيقونة -->
                        <div class="guidance-field">

                            <label for="icon">
                                أيقونة الإرشاد
                                <span class="guidance-required">*</span>
                            </label>

                            <select id="icon" name="icon" required>

                                <option value="">اختاري الأيقونة</option>

                                <option
                                    value="child_care_rounded"
                                    @selected(old('icon') === 'child_care_rounded')
                                >
                                    👶 الطفل
                                </option>

                                <option
                                    value="water_drop_rounded"
                                    @selected(old('icon') === 'water_drop_rounded')
                                >
                                    💧 قراءة السكر
                                </option>

                                <option
                                    value="restaurant_rounded"
                                    @selected(old('icon') === 'restaurant_rounded')
                                >
                                    🍽️ الوجبات
                                </option>

                                <option
                                    value="medical_services_rounded"
                                    @selected(old('icon') === 'medical_services_rounded')
                                >
                                    🏥 الرعاية الطبية
                                </option>

                                <option
                                    value="menu_book_rounded"
                                    @selected(old('icon') === 'menu_book_rounded')
                                >
                                    📖 دليل الاستخدام
                                </option>

                            </select>

                            <span class="guidance-help">
                                اختاري الأيقونة التي تناسب موضوع الإرشاد.
                            </span>

                        </div>

                        <!-- اختيار اللون -->
                        <div class="guidance-field">

                            <label for="color">
                                لون الإرشاد
                                <span class="guidance-required">*</span>
                            </label>

                            <div class="guidance-color-wrapper">

                                <input
                                    type="color"
                                    id="color"
                                    name="color"
                                    value="{{ old('color', '#35A89C') }}"
                                    required
                                >

                                <span
                                    class="guidance-color-value"
                                    id="guidanceColorValue"
                                >
                                    {{ old('color', '#35A89C') }}
                                </span>

                            </div>

                            <span class="guidance-help">
                                اللون سيُستخدم في أيقونة الإرشاد داخل التطبيق.
                            </span>

                        </div>

                        <!-- ترتيب الظهور -->
                        <div class="guidance-field">

                            <label for="display_order">
                                ترتيب الظهور
                                <span class="guidance-required">*</span>
                            </label>

                            <input
                                type="number"
                                id="display_order"
                                name="display_order"
                                min="1"
                                max="10000"
                                value="{{ old('display_order', 6) }}"
                                required
                            >

                            <span class="guidance-help">
                                الرقم الأصغر يظهر أولًا في دليل الاستخدام.
                            </span>

                        </div>

                        <!-- حالة الإرشاد -->
                        <div class="guidance-field">

                            <label for="is_active">
                                حالة الإرشاد
                                <span class="guidance-required">*</span>
                            </label>

                            <select
                                id="is_active"
                                name="is_active"
                                required
                            >

                                <option
                                    value="1"
                                    @selected(old('is_active', '1') == '1')
                                >
                                    مفعّل
                                </option>

                                <option
                                    value="0"
                                    @selected(old('is_active') == '0')
                                >
                                    معطّل
                                </option>

                            </select>

                            <span class="guidance-help">
                                الإرشاد المعطّل لن يظهر للمستخدم في Flutter
                                بعد اكتمال ربط التطبيق بالـAPI.
                            </span>

                        </div>

                    </div>

                    <!-- خطوات استخدام الإرشاد -->
                    <div class="guidance-details-section">

                        <div class="guidance-details-header">

                            <h3>
                                كيف تستخدم هذه الميزة؟
                            </h3>

                            <button
                                type="button"
                                class="guidance-add-detail"
                                onclick="addGuidanceDetail()"
                            >
                                ＋ إضافة خطوة
                            </button>

                        </div>

                        <p class="guidance-help">
                            اكتبي خطوات استخدام الميزة بالترتيب.
                            يجب إضافة خطوة واحدة على الأقل.
                        </p>

                        <div id="guidanceDetailsContainer">

                            @foreach(old('details', ['']) as $detail)

                                <div class="guidance-detail-row">

                                    <span class="guidance-detail-number">
                                        {{ $loop->iteration }}
                                    </span>

                                    <input
                                        type="text"
                                        name="details[]"
                                        class="guidance-detail-input"
                                        value="{{ $detail }}"
                                        maxlength="1000"
                                        placeholder="اكتبي خطوة الاستخدام..."
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="guidance-remove-detail"
                                        onclick="removeGuidanceDetail(this)"
                                        aria-label="حذف الخطوة"
                                        title="حذف الخطوة"
                                    >
                                        ×
                                    </button>

                                </div>

                            @endforeach

                        </div>

                        @error('details')
                            <span class="guidance-error">{{ $message }}</span>
                        @enderror

                    </div>

                    <!-- أزرار الحفظ والإلغاء -->
                    <div class="guidance-form-actions">

                        <button
                            type="submit"
                            class="guidance-save-button"
                        >
                            حفظ الإرشاد
                        </button>

                        <a
                            href="{{ route('admin.guidance.index') }}"
                            class="guidance-cancel-button"
                        >
                            إلغاء
                        </a>

                    </div>

                </form>

            </section>

        </div>

    </main>

</div>

<script>
    // تحديث قيمة اللون المختار
    const colorInput = document.getElementById('color');
    const colorValue = document.getElementById('guidanceColorValue');

    colorInput.addEventListener('input', function () {
        colorValue.textContent = this.value.toUpperCase();
    });

    // إعادة ترقيم خطوات الاستخدام
    function updateGuidanceDetailNumbers() {
        const rows = document.querySelectorAll('.guidance-detail-row');

        rows.forEach(function (row, index) {
            const number = row.querySelector('.guidance-detail-number');
            number.textContent = index + 1;
        });
    }

    // إضافة خطوة جديدة
    function addGuidanceDetail() {
        const container = document.getElementById('guidanceDetailsContainer');

        const row = document.createElement('div');
        row.className = 'guidance-detail-row';

        const number = document.createElement('span');
        number.className = 'guidance-detail-number';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'details[]';
        input.className = 'guidance-detail-input';
        input.placeholder = 'اكتبي خطوة الاستخدام...';
        input.maxLength = 1000;
        input.required = true;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'guidance-remove-detail';
        removeButton.textContent = '×';
        removeButton.title = 'حذف الخطوة';
        removeButton.setAttribute('aria-label', 'حذف الخطوة');

        removeButton.addEventListener('click', function () {
            removeGuidanceDetail(this);
        });

        row.appendChild(number);
        row.appendChild(input);
        row.appendChild(removeButton);

        container.appendChild(row);

        updateGuidanceDetailNumbers();

        input.focus();
    }

    // حذف خطوة مع ضمان بقاء خطوة واحدة على الأقل
    function removeGuidanceDetail(button) {
        const rows = document.querySelectorAll('.guidance-detail-row');

        if (rows.length <= 1) {
            alert('يجب أن يحتوي الإرشاد على خطوة واحدة على الأقل.');
            return;
        }

        button.closest('.guidance-detail-row').remove();

        updateGuidanceDetailNumbers();
    }
</script>

</body>
</html>