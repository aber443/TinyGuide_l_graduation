<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الإرشادات | TinyGuide</title>

    <link rel="stylesheet" href="{{ asset('css/admin-layout.css') }}">

    <style>
        .tg-guidance {
            min-width: 0;
            min-height: 100vh;
            background: #ffffff;
            color: #173d4b;
            font-family: Arial, sans-serif;
        }

        .tg-guidance * {
            box-sizing: border-box;
        }

        .guidance-content {
            padding: clamp(16px, 2vw, 26px);
        }

        /* رأس الصفحة */
        .guidance-header {
            min-height: 86px;
            padding: 14px 20px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            position: relative;
            overflow: hidden;
            border: 1.5px solid #a8d3d0;
            border-radius: 15px;
            background: linear-gradient(
                110deg,
                #f8fcfc 0%,
                #edf8f7 100%
            );
            box-shadow: 0 2px 7px #1a4f5808;
        }

        .guidance-header::before {
            content: "";
            position: absolute;
            inset-block: 0;
            inset-inline-start: 0;
            width: 4px;
            background: #159e9a;
        }

        .guidance-heading {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .guidance-heading-icon {
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: #159e9a;
            color: white;
            font-size: 27px;
        }

        .guidance-heading h1 {
            margin: 0;
            font-size: clamp(22px, 2vw, 29px);
            color: #173d4b;
        }

        .guidance-heading p {
            margin: 7px 0 0;
            color: #607d87;
            font-size: 13px;
        }

        /* البطاقات الإحصائية */
        .guidance-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .guidance-stat-card {
            min-height: 125px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1.5px solid #a8d3d0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 2px 5px #1a4f580d;
        }

        .guidance-stat-card h2 {
            margin: 0 0 12px;
            color: #607d87;
            font-size: 14px;
            font-weight: 600;
        }

        .guidance-stat-card strong {
            color: #173d4b;
            font-size: 29px;
        }

        .guidance-stat-icon {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            display: grid;
            place-items: center;
            border: 1px solid #a8d3d0;
            border-radius: 13px;
            background: #eaf8f7;
            color: #159e9a;
            font-size: 25px;
        }

        /* قسم الإرشادات */
        .guidance-panel {
            padding: 20px;
            border: 1.5px solid #a8d3d0;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 2px 5px #1a4f580a;
        }

        .guidance-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .guidance-panel-header h2 {
            margin: 0;
            font-size: 18px;
            color: #173d4b;
        }

        .guidance-panel-header p {
            margin: 7px 0 0;
            color: #78909a;
            font-size: 12px;
        }

        .guidance-add-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 43px;
            padding: 10px 20px;
            border: 1.5px solid #118783;
            border-radius: 9px;
            background: #159e9a;
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .guidance-add-button:hover {
            background: #118783;
            color: white;
        }

        /* الجدول */
        .guidance-table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1.5px solid #a8d3d0;
            border-radius: 11px;
        }

        .guidance-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
            text-align: right;
        }

        .guidance-table thead {
            background: #f0f8f8;
        }

        .guidance-table th {
            padding: 16px;
            color: #365966;
            font-size: 13px;
            font-weight: 700;
            border-bottom: 1.5px solid #a8d3d0;
        }

        .guidance-table td {
            padding: 16px;
            color: #496571;
            font-size: 13px;
            border-bottom: 1px solid #cfe5e3;
            vertical-align: middle;
        }

        .guidance-table tbody tr:last-child td {
            border-bottom: none;
        }

        .guidance-table tbody tr:hover {
            background: #fbfefe;
        }

        .guidance-title {
            color: #173d4b;
            font-weight: 700;
            font-size: 13px;
        }

        .guidance-description {
            margin-top: 6px;
            color: #78909a;
            font-size: 12px;
            line-height: 1.8;
        }

        .guidance-icon-box {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            border: 1px solid #a8d3d0;
            border-radius: 11px;
            font-size: 23px;
        }

        .guidance-order {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 8px;
            border: 1.5px solid #a8d3d0;
            border-radius: 8px;
            background: #f8fcfc;
            color: #365966;
            font-weight: 700;
        }

        .guidance-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 12px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .guidance-status.active {
            border-color: #a6d9b8;
            background: #e8f7ee;
            color: #25834a;
        }

        .guidance-status.inactive {
            border-color: #cbd3d8;
            background: #f1f3f5;
            color: #75838c;
        }

        /* أزرار الإجراءات */
        .guidance-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .guidance-edit-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            border: 1.5px solid #a8d3d0;
            border-radius: 8px;
            background: #ffffff;
            color: #176d70;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .guidance-edit-button:hover {
            background: #eaf8f7;
            color: #147e7b;
        }

        /* زر حذف الإرشاد */
        .guidance-delete-button {
            padding: 8px 14px;
            border: 1.5px solid #e5b0b0;
            border-radius: 8px;
            background: #fff5f5;
            color: #b33d3d;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .guidance-delete-button:hover {
            background: #ffe6e6;
        }

        .guidance-empty {
            padding: 55px 20px !important;
            text-align: center;
        }

        .guidance-empty-icon {
            font-size: 42px;
            margin-bottom: 15px;
        }

        .guidance-empty h3 {
            margin: 0 0 10px;
            color: #365966;
            font-size: 17px;
        }

        .guidance-empty p {
            margin: 0;
            color: #78909a;
            font-size: 13px;
            line-height: 1.9;
        }

        /* رسالة النجاح */
        .guidance-success {
            margin-bottom: 18px;
            padding: 14px 18px;
            border: 1.5px solid #a6d9b8;
            border-radius: 10px;
            background: #e8f7ee;
            color: #25834a;
            font-size: 13px;
            font-weight: 700;
        }

        /* نافذة تأكيد الحذف */
        .guidance-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(20, 45, 55, 0.55);
        }

        .guidance-modal.show {
            display: flex;
        }

        .guidance-modal-content {
            width: 100%;
            max-width: 580px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 25px;
            border: 1.5px solid #a8d3d0;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.15);
        }

        .guidance-delete-content {
            max-width: 440px;
            text-align: center;
        }

        .guidance-delete-icon {
            font-size: 42px;
            margin-bottom: 12px;
        }

        .guidance-delete-title {
            margin: 0 0 12px;
            color: #173d4b;
            font-size: 20px;
        }

        .guidance-delete-message {
            color: #607d87;
            font-size: 14px;
            line-height: 2;
            margin-bottom: 22px;
        }

        .guidance-delete-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .guidance-cancel-button,
        .guidance-confirm-delete {
            min-width: 110px;
            padding: 11px 18px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .guidance-cancel-button {
            border: 1.5px solid #a8d3d0;
            background: #ffffff;
            color: #176d70;
        }

        .guidance-confirm-delete {
            border: 1.5px solid #b33d3d;
            background: #c94b4b;
            color: white;
        }

        .guidance-confirm-delete:hover {
            background: #b33d3d;
        }

        @media (max-width: 760px) {
            .guidance-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .guidance-stats {
                grid-template-columns: 1fr;
            }

            .guidance-panel-header {
                flex-direction: column;
                align-items: stretch;
            }

            .guidance-add-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    @include('partials.admin-sidebar')

    <main class="main-content tg-guidance">

        <div class="guidance-content">

            <!-- رأس الصفحة -->
            <div class="guidance-header">

                <div class="guidance-heading">

                    <div class="guidance-heading-icon" aria-hidden="true">
                        📖
                    </div>

                    <div>
                        <h1>إدارة الإرشادات</h1>
                    
                    </div>

                </div>

            </div>

            <!-- رسالة النجاح -->
            @if(session('success'))
                <div class="guidance-success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <!-- البطاقات الإحصائية -->
            <section class="guidance-stats">

                <article class="guidance-stat-card">

                    <div>
                        <h2>إجمالي الإرشادات</h2>
                        <strong>{{ $totalGuidance }}</strong>
                    </div>

                    <div class="guidance-stat-icon">
                        📚
                    </div>

                </article>

                <article class="guidance-stat-card">

                    <div>
                        <h2>الإرشادات المفعّلة</h2>
                        <strong>{{ $activeGuidance }}</strong>
                    </div>

                    <div class="guidance-stat-icon">
                        ✅
                    </div>

                </article>

                <article class="guidance-stat-card">

                    <div>
                        <h2>الإرشادات المعطّلة</h2>
                        <strong>{{ $inactiveGuidance }}</strong>
                    </div>

                    <div class="guidance-stat-icon">
                        ⏸️
                    </div>

                </article>

            </section>

            <!-- جدول الإرشادات -->
            <section class="guidance-panel">

                <div class="guidance-panel-header">

                    <div>
                        <h2>قائمة الإرشادات</h2>
                      
                    </div>

                    <a
                        href="{{ route('admin.guidance.create') }}"
                        class="guidance-add-button"
                    >
                        <span>＋</span>
                        إضافة إرشاد
                    </a>

                </div>

                <div class="guidance-table-wrapper">

                    <table class="guidance-table">

                        <thead>
                            <tr>
                                <th>الإرشاد</th>
                                <th>الأيقونة</th>
                                <th>الترتيب</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($guidancePages as $page)

                                @php
                                    $icons = [
                                        'child_care_rounded' => '👶',
                                        'water_drop_rounded' => '💧',
                                        'restaurant_rounded' => '🍽️',
                                        'medical_services_rounded' => '🏥',
                                        'menu_book_rounded' => '📖',
                                    ];

                                    $icon = $icons[$page->icon] ?? '📖';
                                @endphp

                                <tr>

                                    <td>
                                        <div class="guidance-title">
                                            {{ $page->title }}
                                        </div>

                                        <div class="guidance-description">
                                            {{ $page->description }}
                                        </div>
                                    </td>

                                    <td>
                                        <div
                                            class="guidance-icon-box"
                                            style="
                                                background-color: {{ $page->color }}20;
                                                color: {{ $page->color }};
                                            "
                                        >
                                            {{ $icon }}
                                        </div>
                                    </td>

                                    <td>
                                        <span class="guidance-order">
                                            {{ $page->display_order }}
                                        </span>
                                    </td>

                                    <td>
                                        @if($page->is_active)
                                            <span class="guidance-status active">
                                                مفعّل
                                            </span>
                                        @else
                                            <span class="guidance-status inactive">
                                                معطّل
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="guidance-actions">

                                            <!-- تعديل -->
                                            <a
                                                href="{{ route('admin.guidance.edit', $page) }}"
                                                class="guidance-edit-button"
                                            >
                                                تعديل
                                            </a>

                                            <!-- حذف -->
                                            <button
                                                type="button"
                                                class="guidance-delete-button"
                                                data-title="{{ $page->title }}"
                                                data-delete-url="{{ route('admin.guidance.destroy', $page) }}"
                                                onclick="openDeleteModal(this)"
                                            >
                                                حذف
                                            </button>

                                        </div>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="guidance-empty">

                                        <div class="guidance-empty-icon">
                                            📖
                                        </div>

                                        <h3>لا توجد إرشادات حاليًا</h3>

                                        <p>
                                            لم تتم إضافة أي إرشادات إلى قاعدة البيانات بعد.
                                        </p>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

    </main>

</div>

<!-- نافذة تأكيد الحذف -->
<div class="guidance-modal" id="deleteGuidanceModal" onclick="closeDeleteModal(event)">

    <div
        class="guidance-modal-content guidance-delete-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteGuidanceTitle"
    >

        <div class="guidance-delete-icon" aria-hidden="true">
            🗑️
        </div>

        <h2 class="guidance-delete-title" id="deleteGuidanceTitle">
            تأكيد حذف الإرشاد
        </h2>

        <p class="guidance-delete-message">
            هل أنتِ متأكدة من حذف الإرشاد
            <strong id="deleteGuidanceName"></strong>؟
            <br>
            لا يمكن التراجع عن الحذف.
        </p>

        <form id="deleteGuidanceForm" method="POST" action="">
            @csrf
            @method('DELETE')

            <div class="guidance-delete-actions">

                <button
                    type="button"
                    class="guidance-cancel-button"
                    onclick="closeDeleteModal()"
                >
                    إلغاء
                </button>

                <button
                    type="submit"
                    class="guidance-confirm-delete"
                >
                    تأكيد الحذف
                </button>

            </div>
        </form>

    </div>

</div>

<script>
    // فتح نافذة تأكيد الحذف
    function openDeleteModal(button) {
        const modal = document.getElementById('deleteGuidanceModal');

        const title = button.dataset.title || '';
        const deleteUrl = button.dataset.deleteUrl || '';

        document.getElementById('deleteGuidanceName').textContent = title;

        document.getElementById('deleteGuidanceForm').action = deleteUrl;

        modal.classList.add('show');
    }

    // إغلاق نافذة تأكيد الحذف
    function closeDeleteModal(event = null) {
        const modal = document.getElementById('deleteGuidanceModal');

        if (event && event.target !== modal) {
            return;
        }

        modal.classList.remove('show');
    }

    // إغلاق النافذة بزر Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            document.getElementById('deleteGuidanceModal').classList.remove('show');
        }
    });
</script>

</body>
</html>