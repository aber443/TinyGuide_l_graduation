<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        return response(
            'صفحة الأنشطة في لوحة التحكم غير مفعلة حالياً.',
            404
        );
    }
}