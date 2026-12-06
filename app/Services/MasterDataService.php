<?php

namespace App\Services;

use App\Exceptions\MasterDataInUseException;
use App\Models\Category;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MasterDataService
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data, User $admin, ?Request $request = null): Category
    {
        return DB::transaction(function () use ($data, $admin, $request): Category {
            $slug = $this->generateUniqueCategorySlug((string) $data['name']);

            $category = Category::create([
                'name' => (string) $data['name'],
                'slug' => $slug,
                'icon' => filled($data['icon'] ?? null) ? (string) $data['icon'] : 'folder',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.category_created',
                description: "Menambahkan kategori arsip \"{$category->name}\".",
                subject: $category,
                metadata: ['slug' => $category->slug],
                request: $request,
            );

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(Category $category, array $data, User $admin, ?Request $request = null): Category
    {
        return DB::transaction(function () use ($category, $data, $admin, $request): Category {
            $newName = (string) $data['name'];
            $slug = $newName !== $category->name
                ? $this->generateUniqueCategorySlug($newName, $category->id)
                : $category->slug;

            $category->update([
                'name' => $newName,
                'slug' => $slug,
                'icon' => filled($data['icon'] ?? null) ? (string) $data['icon'] : $category->icon,
                'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
                'is_active' => (bool) ($data['is_active'] ?? $category->is_active),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.category_updated',
                description: "Memperbarui kategori arsip \"{$category->name}\".",
                subject: $category,
                metadata: ['slug' => $category->slug, 'is_active' => $category->is_active],
                request: $request,
            );

            return $category->fresh();
        });
    }

    public function toggleCategory(Category $category, User $admin, ?Request $request = null): Category
    {
        return DB::transaction(function () use ($category, $admin, $request): Category {
            $category->update(['is_active' => ! $category->is_active]);

            $state = $category->is_active ? 'mengaktifkan' : 'menonaktifkan';
            $this->activityLog->record(
                user: $admin,
                action: 'master_data.category_toggled',
                description: "Administrator {$state} kategori \"{$category->name}\".",
                subject: $category,
                metadata: ['is_active' => $category->is_active],
                request: $request,
            );

            return $category->fresh();
        });
    }

    /**
     * @throws MasterDataInUseException
     */
    public function deleteCategory(Category $category, User $admin, ?Request $request = null): void
    {
        if ($category->archives()->withTrashed()->exists()) {
            throw new MasterDataInUseException(
                "Kategori \"{$category->name}\" tidak dapat dihapus karena masih digunakan oleh arsip mahasiswa. Nonaktifkan saja jika tidak ingin dipakai lagi."
            );
        }

        DB::transaction(function () use ($category, $admin, $request): void {
            $name = $category->name;
            $category->delete();

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.category_deleted',
                description: "Menghapus kategori arsip \"{$name}\".",
                subject: $category,
                request: $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubject(array $data, User $admin, ?Request $request = null): Subject
    {
        return DB::transaction(function () use ($data, $admin, $request): Subject {
            $subject = Subject::create([
                'code' => filled($data['code'] ?? null) ? strtoupper((string) $data['code']) : null,
                'name' => (string) $data['name'],
                'study_program' => filled($data['study_program'] ?? null) ? (string) $data['study_program'] : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.subject_created',
                description: "Menambahkan mata kuliah \"{$subject->name}\".",
                subject: $subject,
                metadata: ['code' => $subject->code],
                request: $request,
            );

            return $subject;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSubject(Subject $subject, array $data, User $admin, ?Request $request = null): Subject
    {
        return DB::transaction(function () use ($subject, $data, $admin, $request): Subject {
            $subject->update([
                'code' => filled($data['code'] ?? null) ? strtoupper((string) $data['code']) : null,
                'name' => (string) $data['name'],
                'study_program' => filled($data['study_program'] ?? null) ? (string) $data['study_program'] : null,
                'is_active' => (bool) ($data['is_active'] ?? $subject->is_active),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.subject_updated',
                description: "Memperbarui mata kuliah \"{$subject->name}\".",
                subject: $subject,
                metadata: ['code' => $subject->code, 'is_active' => $subject->is_active],
                request: $request,
            );

            return $subject->fresh();
        });
    }

    public function toggleSubject(Subject $subject, User $admin, ?Request $request = null): Subject
    {
        return DB::transaction(function () use ($subject, $admin, $request): Subject {
            $subject->update(['is_active' => ! $subject->is_active]);

            $state = $subject->is_active ? 'mengaktifkan' : 'menonaktifkan';
            $this->activityLog->record(
                user: $admin,
                action: 'master_data.subject_toggled',
                description: "Administrator {$state} mata kuliah \"{$subject->name}\".",
                subject: $subject,
                metadata: ['is_active' => $subject->is_active],
                request: $request,
            );

            return $subject->fresh();
        });
    }

    /**
     * @throws MasterDataInUseException
     */
    public function deleteSubject(Subject $subject, User $admin, ?Request $request = null): void
    {
        if ($subject->archives()->withTrashed()->exists()) {
            throw new MasterDataInUseException(
                "Mata kuliah \"{$subject->name}\" tidak dapat dihapus karena masih digunakan oleh arsip mahasiswa. Nonaktifkan saja agar tidak muncul di pilihan baru."
            );
        }

        DB::transaction(function () use ($subject, $admin, $request): void {
            $name = $subject->name;
            $subject->delete();

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.subject_deleted',
                description: "Menghapus mata kuliah \"{$name}\".",
                subject: $subject,
                request: $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSemester(array $data, User $admin, ?Request $request = null): Semester
    {
        return DB::transaction(function () use ($data, $admin, $request): Semester {
            $semester = Semester::create([
                'name' => (string) $data['name'],
                'order_number' => (int) ($data['order_number'] ?? 1),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.semester_created',
                description: "Menambahkan semester \"{$semester->name}\".",
                subject: $semester,
                metadata: ['order_number' => $semester->order_number],
                request: $request,
            );

            return $semester;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSemester(Semester $semester, array $data, User $admin, ?Request $request = null): Semester
    {
        return DB::transaction(function () use ($semester, $data, $admin, $request): Semester {
            $semester->update([
                'name' => (string) $data['name'],
                'order_number' => (int) ($data['order_number'] ?? $semester->order_number),
                'is_active' => (bool) ($data['is_active'] ?? $semester->is_active),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.semester_updated',
                description: "Memperbarui semester \"{$semester->name}\".",
                subject: $semester,
                metadata: ['order_number' => $semester->order_number, 'is_active' => $semester->is_active],
                request: $request,
            );

            return $semester->fresh();
        });
    }

    public function toggleSemester(Semester $semester, User $admin, ?Request $request = null): Semester
    {
        return DB::transaction(function () use ($semester, $admin, $request): Semester {
            $semester->update(['is_active' => ! $semester->is_active]);

            $state = $semester->is_active ? 'mengaktifkan' : 'menonaktifkan';
            $this->activityLog->record(
                user: $admin,
                action: 'master_data.semester_toggled',
                description: "Administrator {$state} semester \"{$semester->name}\".",
                subject: $semester,
                metadata: ['is_active' => $semester->is_active],
                request: $request,
            );

            return $semester->fresh();
        });
    }

    /**
     * @throws MasterDataInUseException
     */
    public function deleteSemester(Semester $semester, User $admin, ?Request $request = null): void
    {
        if ($semester->archives()->withTrashed()->exists()) {
            throw new MasterDataInUseException(
                "Semester \"{$semester->name}\" tidak dapat dihapus karena masih digunakan oleh arsip mahasiswa. Nonaktifkan saja bila diperlukan."
            );
        }

        DB::transaction(function () use ($semester, $admin, $request): void {
            $name = $semester->name;
            $semester->delete();

            $this->activityLog->record(
                user: $admin,
                action: 'master_data.semester_deleted',
                description: "Menghapus semester \"{$name}\".",
                subject: $semester,
                request: $request,
            );
        });
    }

    private function generateUniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 2;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
