<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Words;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $query = ActivityLog::query()->with('actor:id,name,email');

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', Words::like($search))
                    ->orWhere('action', 'like', Words::like($search))
                    ->orWhere('ip_address', 'like', Words::like($search))
                    ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
            });
        }

        return Inertia::render('ActivityLogs/Index', [
            'logs' => $query->latest('created_at')->paginate(20)->withQueryString(),
            'filters' => $request->only(['category', 'search']),
        ]);
    }
}
