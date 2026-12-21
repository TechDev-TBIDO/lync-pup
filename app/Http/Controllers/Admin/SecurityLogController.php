<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;

/** C-02: read-only Security Log, Super Admin only (route is gated by manage-admins). */
class SecurityLogController extends Controller
{
    public function index(Request $request)
    {
        $events = SecurityEvent::query()
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $eventTypes = SecurityEvent::query()->select('event')->distinct()->orderBy('event')->pluck('event');

        return view('admin.security-log.index', compact('events', 'eventTypes'));
    }
}
