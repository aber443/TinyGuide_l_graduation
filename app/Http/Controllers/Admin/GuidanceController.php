<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuidancePage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuidanceController extends Controller
{
    /**
     * عرض قائمة الإرشادات والإحصائيات.
     */
    public function index()
    {
        $guidancePages = GuidancePage::ordered()->get();

        $totalGuidance = GuidancePage::count();

        $activeGuidance = GuidancePage::active()->count();

        $inactiveGuidance = GuidancePage::where('is_active', false)->count();

        return view('admin.guidance.index', [
            'guidancePages' => $guidancePages,
            'totalGuidance' => $totalGuidance,
            'activeGuidance' => $activeGuidance,
            'inactiveGuidance' => $inactiveGuidance,
        ]);
    }

    /**
     * عرض نموذج إضافة إرشاد جديد.
     */
    public function create()
    {
        return view('admin.guidance.create');
    }

    /**
     * حفظ إرشاد جديد في قاعدة البيانات.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'max:2000',
            ],

            'icon' => [
                'required',
                'string',
                Rule::in([
                    'child_care_rounded',
                    'water_drop_rounded',
                    'restaurant_rounded',
                    'medical_services_rounded',
                    'menu_book_rounded',
                ]),
            ],

            'color' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            'details' => [
                'required',
                'array',
                'min:1',
            ],

            'details.*' => [
                'required',
                'string',
                'max:1000',
            ],

            'display_order' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        GuidancePage::create($validated);

        return redirect()
            ->route('admin.guidance.index')
            ->with('success', 'تمت إضافة الإرشاد بنجاح.');
    }

    /**
     * عرض نموذج تعديل إرشاد موجود.
     */
    public function edit(GuidancePage $guidancePage)
    {
        return view('admin.guidance.edit', [
            'guidancePage' => $guidancePage,
        ]);
    }

    /**
     * تحديث بيانات إرشاد موجود في قاعدة البيانات.
     */
    public function update(Request $request, GuidancePage $guidancePage)
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'max:2000',
            ],

            'icon' => [
                'required',
                'string',
                Rule::in([
                    'child_care_rounded',
                    'water_drop_rounded',
                    'restaurant_rounded',
                    'medical_services_rounded',
                    'menu_book_rounded',
                ]),
            ],

            'color' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            'details' => [
                'required',
                'array',
                'min:1',
            ],

            'details.*' => [
                'required',
                'string',
                'max:1000',
            ],

            'display_order' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        $guidancePage->update($validated);

        return redirect()
            ->route('admin.guidance.index')
            ->with('success', 'تم تعديل الإرشاد بنجاح.');
    }

    /**
     * حذف إرشاد محدد من قاعدة البيانات.
     */
    public function destroy(GuidancePage $guidancePage)
    {
        $guidancePage->delete();

        return redirect()
            ->route('admin.guidance.index')
            ->with('success', 'تم حذف الإرشاد بنجاح.');
    }
}