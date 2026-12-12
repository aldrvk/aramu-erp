<?php

namespace App\Http\Controllers;

use App\Kernel\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->requirePermission('users.view');

        $event = $request->string('event')->toString() ?: null;
        $q = trim($request->string('q')->toString());

        $logs = AuditLog::query()
            ->when($event, fn ($query) => $query->where('event', $event))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('subject_label', 'like', "%{$q}%")
                    ->orWhere('user_name', 'like', "%{$q}%")
                    ->orWhere('summary', 'like', "%{$q}%");
            }))
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'time' => $log->created_at?->format('Y-m-d H:i') ?? '-',
                'user' => $log->user_name,
                'event' => $log->event,
                'subject' => $log->subject_label,
                'summary' => $log->summary,
            ]);

        return Inertia::render('system/AuditLog', [
            'filters' => ['event' => $event ?? '', 'q' => $q],
            'logs' => $logs,
        ]);
    }
}
