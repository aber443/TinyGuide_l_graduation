<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // =====================================
        // التحقق من تسجيل دخول مسؤول النظام
        // =====================================

        $userId = $request->session()->get('user_id');

        if (!$userId) {
            return redirect('/login');
        }

        $user = User::find($userId);

        if (!$user || !$user->isAdmin()) {
            $request->session()->forget('user_id');

            return redirect('/login')
                ->withErrors([
                    'email' => 'هذا الحساب غير مصرح له بالدخول إلى لوحة الإدارة.',
                ]);
        }

        // =====================================
        // تنفيذ الطلب الأصلي
        // =====================================

        $response = $next($request);

        // =====================================
        // إضافة شعار TinyGuide لصفحات HTML
        // =====================================

        $contentType = $response->headers->get(
            'Content-Type',
            ''
        );

        if (
            $response->getStatusCode() === 200 &&
            str_contains($contentType, 'text/html') &&
            method_exists($response, 'getContent') &&
            method_exists($response, 'setContent')
        ) {
            $content = $response->getContent();

            if (
                is_string($content) &&
                stripos($content, '</head>') !== false
            ) {
                $faviconUrl = asset('LogoProj.webp');

                $faviconTag =
                    '<link rel="icon" type="image/webp" href="' .
                    e($faviconUrl) .
                    '">';

                // إزالة روابط الأيقونات القديمة إن وجدت
                $content = preg_replace(
                    '/<link\b[^>]*\brel\s*=\s*["\'](?:shortcut\s+)?icon["\'][^>]*>/i',
                    '',
                    $content
                );

                // إضافة شعار TinyGuide قبل إغلاق head
                $content = preg_replace(
                    '/<\/head>/i',
                    $faviconTag . "\n</head>",
                    $content,
                    1
                );

                $response->setContent($content);
            }
        }

        return $response;
    }
}