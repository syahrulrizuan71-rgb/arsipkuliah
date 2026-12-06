<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\Category;
use App\Services\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request, FavoriteService $favoriteService): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;

        $baseQuery = $favoriteService->queryVisibleFavorites($user);
        $hasAnyFavorites = (clone $baseQuery)->exists();

        $archives = $baseQuery
            ->with(['user.studentProfile', 'category', 'subject', 'semester'])
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($subQuery) use ($prefix): void {
                    $subQuery->where('archives.title', 'like', $prefix)
                        ->orWhere('archives.custom_subject_name', 'like', $prefix)
                        ->orWhereHas('subject', function ($subjectQuery) use ($prefix): void {
                            $subjectQuery->where('name', 'like', $prefix)
                                ->orWhere('code', 'like', $prefix);
                        })
                        ->orWhereHas('user', function ($userQuery) use ($prefix): void {
                            $userQuery->where('name', 'like', $prefix);
                        });
                });
            })
            ->when($categoryId !== null, fn ($q) => $q->where('archives.category_id', $categoryId))
            ->paginate(10)
            ->withQueryString();

        return view('student.favorites.index', [
            'archives' => $archives,
            'hasAnyFavorites' => $hasAnyFavorites,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
            ],
        ]);
    }

    public function toggle(
        Request $request,
        Archive $archive,
        FavoriteService $favoriteService,
    ): RedirectResponse|JsonResponse {
        Gate::authorize('favorite', $archive);

        $favorited = $favoriteService->toggle($request->user(), $archive);
        $message = $favorited
            ? 'Arsip ditambahkan ke Favorit.'
            : 'Arsip dihapus dari Favorit.';

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
