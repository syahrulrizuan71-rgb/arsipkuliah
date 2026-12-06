<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MasterDataInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\StoreSemesterRequest;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Requests\Admin\UpdateSemesterRequest;
use App\Http\Requests\Admin\UpdateSubjectRequest;
use App\Models\Category;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request): View
    {
        $allowedTabs = ['categories', 'subjects', 'semesters'];
        $tab = (string) $request->query('tab', 'categories');
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'categories';
        }

        $categories = Category::query()
            ->withCount(['archives as total_archives_count' => fn ($q) => $q->withTrashed()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $subjects = Subject::query()
            ->withCount(['archives as total_archives_count' => fn ($q) => $q->withTrashed()])
            ->orderBy('name')
            ->get();

        $semesters = Semester::query()
            ->withCount(['archives as total_archives_count' => fn ($q) => $q->withTrashed()])
            ->orderBy('order_number')
            ->orderBy('name')
            ->get();

        return view('admin.master-data.index', [
            'tab' => $tab,
            'categories' => $categories,
            'subjects' => $subjects,
            'semesters' => $semesters,
        ]);
    }

    public function storeCategory(StoreCategoryRequest $request, MasterDataService $masterDataService): RedirectResponse
    {
        $masterDataService->createCategory($request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'categories'])
            ->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function updateCategory(
        UpdateCategoryRequest $request,
        Category $category,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $masterDataService->updateCategory($category, $request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'categories'])
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleCategory(
        Request $request,
        Category $category,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $updated = $masterDataService->toggleCategory($category, $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'categories'])
            ->with('success', $updated->is_active ? "Kategori \"{$updated->name}\" diaktifkan." : "Kategori \"{$updated->name}\" dinonaktifkan.");
    }

    public function destroyCategory(
        Request $request,
        Category $category,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        try {
            $masterDataService->deleteCategory($category, $request->user(), $request);
        } catch (MasterDataInUseException $exception) {
            return redirect()
                ->route('admin.master-data.index', ['tab' => 'categories'])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'categories'])
            ->with('success', 'Kategori berhasil dihapus.');
    }

    public function storeSubject(StoreSubjectRequest $request, MasterDataService $masterDataService): RedirectResponse
    {
        $masterDataService->createSubject($request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'subjects'])
            ->with('success', 'Mata kuliah baru berhasil ditambahkan.');
    }

    public function updateSubject(
        UpdateSubjectRequest $request,
        Subject $subject,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $masterDataService->updateSubject($subject, $request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'subjects'])
            ->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    public function toggleSubject(
        Request $request,
        Subject $subject,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $updated = $masterDataService->toggleSubject($subject, $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'subjects'])
            ->with('success', $updated->is_active ? "Mata kuliah \"{$updated->name}\" diaktifkan." : "Mata kuliah \"{$updated->name}\" dinonaktifkan.");
    }

    public function destroySubject(
        Request $request,
        Subject $subject,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        try {
            $masterDataService->deleteSubject($subject, $request->user(), $request);
        } catch (MasterDataInUseException $exception) {
            return redirect()
                ->route('admin.master-data.index', ['tab' => 'subjects'])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'subjects'])
            ->with('success', 'Mata kuliah berhasil dihapus.');
    }

    public function storeSemester(StoreSemesterRequest $request, MasterDataService $masterDataService): RedirectResponse
    {
        $masterDataService->createSemester($request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'semesters'])
            ->with('success', 'Semester baru berhasil ditambahkan.');
    }

    public function updateSemester(
        UpdateSemesterRequest $request,
        Semester $semester,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $masterDataService->updateSemester($semester, $request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'semesters'])
            ->with('success', 'Semester berhasil diperbarui.');
    }

    public function toggleSemester(
        Request $request,
        Semester $semester,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        $updated = $masterDataService->toggleSemester($semester, $request->user(), $request);

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'semesters'])
            ->with('success', $updated->is_active ? "Semester \"{$updated->name}\" diaktifkan." : "Semester \"{$updated->name}\" dinonaktifkan.");
    }

    public function destroySemester(
        Request $request,
        Semester $semester,
        MasterDataService $masterDataService,
    ): RedirectResponse {
        try {
            $masterDataService->deleteSemester($semester, $request->user(), $request);
        } catch (MasterDataInUseException $exception) {
            return redirect()
                ->route('admin.master-data.index', ['tab' => 'semesters'])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.master-data.index', ['tab' => 'semesters'])
            ->with('success', 'Semester berhasil dihapus.');
    }
}
