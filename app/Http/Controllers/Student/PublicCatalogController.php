<?php

namespace App\Http\Controllers\Student;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $subjectId = $request->filled('subject_id') ? (int) $request->query('subject_id') : null;
        $semesterId = $request->filled('semester_id') ? (int) $request->query('semester_id') : null;
        $studyProgram = trim((string) $request->query('study_program', ''));
        $sort = Archive::normalizeSort($request->query('sort', 'latest'));

        $baseQuery = Archive::query()
            ->where('visibility', ArchiveVisibility::Public->value)
            ->where('moderation_status', '!=', ModerationStatus::Unpublished->value)
            ->whereHas('user', function ($q): void {
                $q->where('status', UserStatus::Active->value);
            });

        $hasAnyPublicArchives = (clone $baseQuery)->exists();

        $query = $baseQuery
            ->with(['user.studentProfile', 'category', 'subject', 'semester'])
            ->withExists([
                'favorites as is_favorited' => function ($q) use ($user): void {
                    $q->where('user_id', $user->id);
                },
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($subQuery) use ($prefix): void {
                    $subQuery->where('title', 'like', $prefix)
                        ->orWhere('custom_subject_name', 'like', $prefix)
                        ->orWhereHas('subject', function ($subjectQuery) use ($prefix): void {
                            $subjectQuery->where('name', 'like', $prefix)
                                ->orWhere('code', 'like', $prefix);
                        })
                        ->orWhereHas('user', function ($userQuery) use ($prefix): void {
                            $userQuery->where('name', 'like', $prefix);
                        });
                });
            })
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($subjectId !== null, fn ($q) => $q->where('subject_id', $subjectId))
            ->when($semesterId !== null, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($studyProgram !== '', function ($q) use ($studyProgram): void {
                $q->whereHas('user.studentProfile', fn ($sub) => $sub->where('study_program', $studyProgram));
            })
            ->applySort($sort);

        $archives = $query->paginate(10)->withQueryString();

        return view('student.public-archives.index', [
            'archives' => $archives,
            'hasAnyPublicArchives' => $hasAnyPublicArchives,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'semesters' => Semester::where('is_active', true)->orderBy('order_number')->get(),
            'studyPrograms' => StudentProfile::activeStudyPrograms(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'subject_id' => $subjectId,
                'semester_id' => $semesterId,
                'study_program' => $studyProgram,
                'sort' => $sort,
            ],
        ]);
    }
}
