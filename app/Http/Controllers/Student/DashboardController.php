<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load(['studentProfile', 'storageQuota']);
        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->withCount([
                'archives' => function ($query) use ($user): void {
                    $query->where('user_id', $user->id);
                },
            ])
            ->withSum([
                'archives' => function ($query) use ($user): void {
                    $query->where('user_id', $user->id);
                },
            ], 'file_size_bytes')
            ->get();

        $recentArchives = $user->archives()
            ->with(['category', 'subject', 'semester'])
            ->latest()
            ->limit(4)
            ->get();

        $tableArchives = $user->archives()
            ->with(['category', 'subject', 'semester'])
            ->withExists([
                'favorites as is_favorited' => function ($q) use ($user): void {
                    $q->where('user_id', $user->id);
                },
            ])
            ->when($selectedCategoryId !== null, fn ($q) => $q->where('category_id', $selectedCategoryId))
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($subQuery) use ($prefix): void {
                    $subQuery->where('title', 'like', $prefix)
                        ->orWhere('custom_subject_name', 'like', $prefix)
                        ->orWhereHas('subject', function ($subjectQuery) use ($prefix): void {
                            $subjectQuery->where('name', 'like', $prefix)
                                ->orWhere('code', 'like', $prefix);
                        });
                });
            })
            ->latest()
            ->limit(8)
            ->get();

        $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

        return view('student.dashboard', [
            'user' => $user,
            'firstName' => $firstName,
            'categories' => $categories,
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'semesters' => Semester::where('is_active', true)->orderBy('order_number')->get(),
            'recentArchives' => $recentArchives,
            'tableArchives' => $tableArchives,
            'selectedCategoryId' => $selectedCategoryId,
            'search' => $search,
        ]);
    }
}
