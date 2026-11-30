<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use App\Services\FCMNotificationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    // ==========================================
    // عرض صفحة الإشعارات
    // ==========================================

    public function index(Request $request)
    {
        $adminId = $request->session()->get('user_id');

        $search = trim((string) $request->query('q', ''));

        // الإشعارات الخاصة بحساب مسؤول النظام
        $receivedNotifications = Notification::where('user_id', $adminId)
            ->latest('created_at')
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->notification_id,
                    'title' => $notification->title,
                    'body' => $notification->message,
                    'type' => $notification->type,
                    'read' => (bool) $notification->is_read,
                    'date' => $notification->created_at?->format('Y-m-d H:i'),
                ];
            })
            ->values();

        // جلب الإشعارات المرسلة من الإدارة
        $sentRecords = Notification::with('user')
            ->where('type', 'admin_announcement')
            ->latest('created_at')
            ->get();

        // تجميع الإشعارات التابعة لعملية إرسال واحدة
        $sentRecords = $sentRecords
            ->groupBy(function ($notification) {
                if ($notification->dispatch_id) {
                    return 'dispatch_' . $notification->dispatch_id;
                }

                return 'notification_' . $notification->notification_id;
            })
            ->map(function ($records) {
                $notification = $records->first();

                $notification->recipient_scope =
                    $notification->recipient_scope ?? 'specific';

                $notification->recipient_name =
                    $notification->user?->name ?? 'غير معروف';

                return $notification;
            })
            ->values();

        // البحث في العنوان أو المحتوى أو اسم المستلم
        if ($search !== '') {
            $sentRecords = $sentRecords
                ->filter(function ($notification) use ($search) {
                    $content = implode(' ', [
                        $notification->title ?? '',
                        $notification->message ?? '',
                        $notification->recipient_name ?? '',
                    ]);

                    return Str::contains(
                        Str::lower($content),
                        Str::lower($search)
                    );
                })
                ->values();
        }

        // تقسيم الإشعارات إلى صفحات
        $perPage = 15;

        $page = max(
            1,
            LengthAwarePaginator::resolveCurrentPage()
        );

        $notifications = new LengthAwarePaginator(
            $sentRecords->forPage($page, $perPage)->values(),
            $sentRecords->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // تجميع إشعارات الصفحة الحالية حسب التاريخ
        $groups = $notifications
            ->getCollection()
            ->groupBy(function ($notification) {
                return $notification->created_at?->format('Y-m-d') ?? '';
            });

        return view('notifications', compact(
            'receivedNotifications',
            'notifications',
            'groups',
            'search'
        ));
    }

    // ==========================================
    // عرض صفحة إنشاء إشعار جديد
    // ==========================================

    public function create()
    {
        $selectedParent = null;

        return view(
            'notifications-create',
            compact('selectedParent')
        );
    }

    // ==========================================
    // البحث عن أولياء الأمور بالاسم
    // GET /notifications/recipients/search
    // ==========================================

    public function searchRecipients(Request $request)
    {
        $search = trim(
            (string) $request->query('q', '')
        );

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $parents = User::query()
            ->where('role', 'parent')
            ->where('is_active', true)
            ->where('name', 'like', '%' . $search . '%')
            ->orderBy('name')
            ->limit(20)
            ->get([
                'user_id',
                'name',
            ]);

        return response()->json($parents);
    }

    // ==========================================
    // تحديد إشعار واحد كمقروء
    // ==========================================

    public function markAsRead(
        Request $request,
        $notificationId
    ) {
        $notification = Notification::where(
            'user_id',
            $request->session()->get('user_id')
        )
            ->where('notification_id', $notificationId)
            ->firstOrFail();

        $notification->update([
            'is_read' => true,
        ]);

        return redirect()
            ->route('notifications.index')
            ->with(
                'success',
                'تم تحديد الإشعار كمقروء.'
            );
    }

    // ==========================================
    // تحديد جميع الإشعارات كمقروءة
    // ==========================================

    public function markAllAsRead(Request $request)
    {
        Notification::where(
            'user_id',
            $request->session()->get('user_id')
        )->update([
            'is_read' => true,
        ]);

        return redirect()
            ->route('notifications.index')
            ->with(
                'success',
                'تم تحديد جميع الإشعارات كمقروءة.'
            );
    }

    // ==========================================
    // حذف إشعار
    // ==========================================

    public function destroy(
        Request $request,
        $notificationId
    ) {
        $notification = Notification::where(
            'user_id',
            $request->session()->get('user_id')
        )
            ->where('notification_id', $notificationId)
            ->firstOrFail();

        $notification->delete();

        return redirect()
            ->route('notifications.index')
            ->with(
                'success',
                'تم حذف الإشعار بنجاح.'
            );
    }

    // ==========================================
    // إرسال إشعار إداري
    // ==========================================

    public function send(
        Request $request,
        FCMNotificationService $fcmService
    ) {
        // التحقق من البيانات القادمة من النموذج
        $validated = $request->validate([
            'title' => 'required|string|max:150',

            'message' => 'required|string|max:1000',

            'recipient_type' => 'required|in:all,specific',

            'recipient_user_id' =>
                'required_if:recipient_type,specific'
                . '|nullable|integer',
        ]);

        // جلب أولياء الأمور النشطين فقط
        $parentsQuery = User::query()
            ->where('role', 'parent')
            ->where('is_active', true);

        // =====================================
        // إرسال لولي أمر محدد
        // =====================================

        if ($validated['recipient_type'] === 'specific') {

            $parent = $parentsQuery
                ->where(
                    'user_id',
                    $validated['recipient_user_id']
                )
                ->first();

            if (!$parent) {
                return back()
                    ->withErrors([
                        'recipient_user_id' =>
                            'ولي الأمر المحدد غير موجود أو حسابه غير نشط.',
                    ])
                    ->withInput();
            }

            $parents = collect([$parent]);

        } else {

            // =====================================
            // إرسال لجميع أولياء الأمور
            // =====================================

            $parents = $parentsQuery->get();
        }

        if ($parents->isEmpty()) {
            return back()
                ->withErrors([
                    'recipient_type' =>
                        'لا يوجد أولياء أمور لاستلام الإشعار.',
                ])
                ->withInput();
        }

        // معرف موحد لعملية الإرسال
        $dispatchId = (string) Str::uuid();

        $recipientScope = $validated['recipient_type'];

        $successCount = 0;
        $failedCount = 0;
        $noDeviceCount = 0;

        // =====================================
        // إرسال الإشعارات
        // =====================================

        foreach ($parents as $parent) {

            $result = $fcmService->sendToUser(
                (int) $parent->user_id,
                $validated['title'],
                $validated['message'],
                [],
                'admin_announcement',
                $dispatchId,
                $recipientScope
            );

            $successCount += $result['success'];

            $failedCount += $result['failed'];

            if ($result['total'] === 0) {
                $noDeviceCount++;
            }
        }

        // =====================================
        // رسالة النتيجة
        // =====================================

        $message = 'تمت معالجة الإشعار لـ '
            . $parents->count()
            . ' من أولياء الأمور.';

        $message .= ' الأجهزة التي استقبلت الإشعار: '
            . $successCount . '.';

        if ($failedCount > 0) {
            $message .= ' فشل الإرسال إلى '
                . $failedCount . ' جهاز.';
        }

        if ($noDeviceCount > 0) {
            $message .= ' عدد أولياء الأمور الذين لا يملكون جهازاً مسجلاً: '
                . $noDeviceCount . '.';
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', $message);
    }
}