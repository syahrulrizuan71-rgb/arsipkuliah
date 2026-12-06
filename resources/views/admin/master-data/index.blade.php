@extends('layouts.admin')

@section('title', 'Master Data — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Master Data')

@section('content')
    @php
        $tabItems = [
            'categories' => ['label' => 'Kategori Arsip', 'count' => $categories->count()],
            'subjects' => ['label' => 'Mata Kuliah', 'count' => $subjects->count()],
            'semesters' => ['label' => 'Semester', 'count' => $semesters->count()],
        ];

        $segmentedTabs = collect($tabItems)->map(fn (array $info, string $key): array => [
            'label' => $info['label'],
            'count' => $info['count'],
            'url' => route('admin.master-data.index', ['tab' => $key]),
            'active' => $tab === $key,
        ])->values()->all();

        $addButtonLabel = match ($tab) {
            'subjects' => 'Tambah Mata Kuliah',
            'semesters' => 'Tambah Semester',
            default => 'Tambah Kategori',
        };
    @endphp

    <div
        x-data="{
            activeTab: @js($tab),
            addModalOpen: false,
            editModalOpen: false,
            deleteModalOpen: false,
            editType: @js($tab),
            editAction: '',
            editForm: {
                name: '',
                icon: 'folder',
                sort_order: 0,
                code: '',
                study_program: '',
                order_number: 1,
                is_active: true,
            },
            deleteAction: '',
            deleteLabel: '',
            deleteUsageCount: 0,
            openEdit(type, action, data) {
                this.editType = type;
                this.editAction = action;
                this.editForm = {
                    name: data.name ?? '',
                    icon: data.icon ?? 'folder',
                    sort_order: data.sort_order ?? 0,
                    code: data.code ?? '',
                    study_program: data.study_program ?? '',
                    order_number: data.order_number ?? 1,
                    is_active: Boolean(data.is_active),
                };
                this.editModalOpen = true;
            },
            openDelete(action, label, usageCount) {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteUsageCount = Number(usageCount || 0);
                this.deleteModalOpen = true;
            },
        }"
        @keydown.escape.window="addModalOpen = false; editModalOpen = false; deleteModalOpen = false"
    >
        <div class="space-y-6">
        {{-- Validation Errors Banner --}}
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                <p class="font-semibold">Gagal menyimpan perubahan:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Tabs & Add Action --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-segmented-tabs :items="$segmentedTabs" />

            <button
                type="button"
                @click="addModalOpen = true"
                class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>{{ $addButtonLabel }}</span>
            </button>
        </div>

        {{-- TAB 1: CATEGORIES --}}
        @if ($tab === 'categories')
            <section class="rounded-xl border border-neutral-200 bg-white">
                @if ($categories->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-neutral-700">Belum ada kategori arsip</p>
                        <p class="mt-1 text-xs text-neutral-500">Tambahkan kategori pertama agar mahasiswa dapat mengelompokkan arsip.</p>
                    </div>
                @else
                    <div class="hidden md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                                <tr>
                                    <th class="px-6 py-3">Nama Kategori</th>
                                    <th class="px-6 py-3">Urutan</th>
                                    <th class="px-6 py-3">Pemakaian</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($categories as $category)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <p class="font-medium text-neutral-900">{{ $category->name }}</p>
                                            <p class="font-mono text-xs text-neutral-500">{{ $category->slug }}</p>
                                        </td>
                                        <td class="px-6 py-4 text-xs text-neutral-700">{{ $category->sort_order }}</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-50 px-2.5 py-0.5 text-xs text-neutral-600">
                                                {{ $category->total_archives_count }} arsip
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span @class([
                                                'inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $category->is_active,
                                                'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $category->is_active,
                                            ])>
                                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEdit('categories', {{ \Illuminate\Support\Js::from(route('admin.master-data.categories.update', $category)) }}, {{ \Illuminate\Support\Js::from(['name' => $category->name, 'icon' => $category->icon ?? 'folder', 'sort_order' => $category->sort_order, 'is_active' => $category->is_active]) }})"
                                                    class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                >
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('admin.master-data.categories.toggle', $category) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                    >
                                                        {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                                <button
                                                    type="button"
                                                    @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.categories.destroy', $category)) }}, {{ \Illuminate\Support\Js::from('Kategori "' . $category->name . '"') }}, {{ (int) $category->total_archives_count }})"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-neutral-200 md:hidden">
                        @foreach ($categories as $category)
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-neutral-900">{{ $category->name }}</p>
                                        <p class="text-xs text-neutral-500">Urutan {{ $category->sort_order }} · {{ $category->total_archives_count }} arsip</p>
                                    </div>
                                    <span @class([
                                        'shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $category->is_active,
                                        'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $category->is_active,
                                    ])>
                                        {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit('categories', {{ \Illuminate\Support\Js::from(route('admin.master-data.categories.update', $category)) }}, {{ \Illuminate\Support\Js::from(['name' => $category->name, 'icon' => $category->icon ?? 'folder', 'sort_order' => $category->sort_order, 'is_active' => $category->is_active]) }})"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.master-data.categories.toggle', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                        >
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.categories.destroy', $category)) }}, {{ \Illuminate\Support\Js::from('Kategori "' . $category->name . '"') }}, {{ (int) $category->total_archives_count }})"
                                        class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 2: SUBJECTS --}}
        @if ($tab === 'subjects')
            <section class="rounded-xl border border-neutral-200 bg-white">
                @if ($subjects->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-neutral-700">Belum ada mata kuliah</p>
                        <p class="mt-1 text-xs text-neutral-500">Tambahkan mata kuliah agar mahasiswa dapat memilihnya secara terstruktur.</p>
                    </div>
                @else
                    <div class="hidden md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                                <tr>
                                    <th class="px-6 py-3">Kode</th>
                                    <th class="px-6 py-3">Mata Kuliah</th>
                                    <th class="px-6 py-3">Program Studi</th>
                                    <th class="px-6 py-3">Pemakaian</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($subjects as $subject)
                                    <tr>
                                        <td class="px-6 py-4 font-mono text-xs text-neutral-700">{{ $subject->code ?? '-' }}</td>
                                        <td class="px-6 py-4 font-medium text-neutral-900">{{ $subject->name }}</td>
                                        <td class="px-6 py-4 text-xs text-neutral-600">{{ $subject->study_program ?? 'Umum' }}</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-50 px-2.5 py-0.5 text-xs text-neutral-600">
                                                {{ $subject->total_archives_count }} arsip
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span @class([
                                                'inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $subject->is_active,
                                                'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $subject->is_active,
                                            ])>
                                                {{ $subject->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEdit('subjects', {{ \Illuminate\Support\Js::from(route('admin.master-data.subjects.update', $subject)) }}, {{ \Illuminate\Support\Js::from(['code' => $subject->code ?? '', 'name' => $subject->name, 'study_program' => $subject->study_program ?? '', 'is_active' => $subject->is_active]) }})"
                                                    class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                >
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('admin.master-data.subjects.toggle', $subject) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                    >
                                                        {{ $subject->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                                <button
                                                    type="button"
                                                    @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.subjects.destroy', $subject)) }}, {{ \Illuminate\Support\Js::from('Mata Kuliah "' . $subject->name . '"') }}, {{ (int) $subject->total_archives_count }})"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-neutral-200 md:hidden">
                        @foreach ($subjects as $subject)
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-neutral-900">{{ $subject->name }}</p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $subject->code ?? 'Tanpa Kode' }} · {{ $subject->study_program ?? 'Umum' }} · {{ $subject->total_archives_count }} arsip
                                        </p>
                                    </div>
                                    <span @class([
                                        'shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $subject->is_active,
                                        'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $subject->is_active,
                                    ])>
                                        {{ $subject->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit('subjects', {{ \Illuminate\Support\Js::from(route('admin.master-data.subjects.update', $subject)) }}, {{ \Illuminate\Support\Js::from(['code' => $subject->code ?? '', 'name' => $subject->name, 'study_program' => $subject->study_program ?? '', 'is_active' => $subject->is_active]) }})"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.master-data.subjects.toggle', $subject) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                        >
                                            {{ $subject->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.subjects.destroy', $subject)) }}, {{ \Illuminate\Support\Js::from('Mata Kuliah "' . $subject->name . '"') }}, {{ (int) $subject->total_archives_count }})"
                                        class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 3: SEMESTERS --}}
        @if ($tab === 'semesters')
            <section class="rounded-xl border border-neutral-200 bg-white">
                @if ($semesters->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-neutral-700">Belum ada data semester</p>
                        <p class="mt-1 text-xs text-neutral-500">Tambahkan daftar semester (Semester 1–8 / Umum).</p>
                    </div>
                @else
                    <div class="hidden md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                                <tr>
                                    <th class="px-6 py-3">Nama Semester</th>
                                    <th class="px-6 py-3">Nomor Urut</th>
                                    <th class="px-6 py-3">Pemakaian</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($semesters as $semester)
                                    <tr>
                                        <td class="px-6 py-4 font-medium text-neutral-900">{{ $semester->name }}</td>
                                        <td class="px-6 py-4 text-xs text-neutral-700">{{ $semester->order_number }}</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-50 px-2.5 py-0.5 text-xs text-neutral-600">
                                                {{ $semester->total_archives_count }} arsip
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span @class([
                                                'inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $semester->is_active,
                                                'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $semester->is_active,
                                            ])>
                                                {{ $semester->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEdit('semesters', {{ \Illuminate\Support\Js::from(route('admin.master-data.semesters.update', $semester)) }}, {{ \Illuminate\Support\Js::from(['name' => $semester->name, 'order_number' => $semester->order_number, 'is_active' => $semester->is_active]) }})"
                                                    class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                >
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('admin.master-data.semesters.toggle', $semester) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                    >
                                                        {{ $semester->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                                <button
                                                    type="button"
                                                    @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.semesters.destroy', $semester)) }}, {{ \Illuminate\Support\Js::from('Semester "' . $semester->name . '"') }}, {{ (int) $semester->total_archives_count }})"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-neutral-200 md:hidden">
                        @foreach ($semesters as $semester)
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-neutral-900">{{ $semester->name }}</p>
                                        <p class="text-xs text-neutral-500">Urutan {{ $semester->order_number }} · {{ $semester->total_archives_count }} arsip</p>
                                    </div>
                                    <span @class([
                                        'shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $semester->is_active,
                                        'border-neutral-200 bg-neutral-100 text-neutral-600' => ! $semester->is_active,
                                    ])>
                                        {{ $semester->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit('semesters', {{ \Illuminate\Support\Js::from(route('admin.master-data.semesters.update', $semester)) }}, {{ \Illuminate\Support\Js::from(['name' => $semester->name, 'order_number' => $semester->order_number, 'is_active' => $semester->is_active]) }})"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.master-data.semesters.toggle', $semester) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700"
                                        >
                                            {{ $semester->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.master-data.semesters.destroy', $semester)) }}, {{ \Illuminate\Support\Js::from('Semester "' . $semester->name . '"') }}, {{ (int) $semester->total_archives_count }})"
                                        class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
        </div>

        {{-- ADD MODAL --}}
        <div
            x-show="addModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="add-master-data-title"
        >
            <div @click.outside="addModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="add-master-data-title" class="text-base font-semibold text-neutral-900">{{ $addButtonLabel }}</h2>

                @if ($tab === 'categories')
                    <form method="POST" action="{{ route('admin.master-data.categories.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="add_cat_name" class="block text-xs font-medium text-neutral-700">Nama Kategori</label>
                            <input
                                id="add_cat_name"
                                name="name"
                                type="text"
                                required
                                maxlength="100"
                                placeholder="Contoh: Tugas Akhir / Skripsi"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="add_cat_sort" class="block text-xs font-medium text-neutral-700">Urutan</label>
                                <input
                                    id="add_cat_sort"
                                    name="sort_order"
                                    type="number"
                                    min="0"
                                    max="255"
                                    value="{{ $categories->count() + 1 }}"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="add_cat_icon" class="block text-xs font-medium text-neutral-700">Ikon (Opsional)</label>
                                <input
                                    id="add_cat_icon"
                                    name="icon"
                                    type="text"
                                    maxlength="50"
                                    value="folder"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="addModalOpen = false" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50">
                                Batal
                            </button>
                            <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800">
                                Simpan Kategori
                            </button>
                        </div>
                    </form>
                @elseif ($tab === 'subjects')
                    <form method="POST" action="{{ route('admin.master-data.subjects.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="add_subj_code" class="block text-xs font-medium text-neutral-700">Kode Mata Kuliah (Opsional)</label>
                            <input
                                id="add_subj_code"
                                name="code"
                                type="text"
                                maxlength="30"
                                placeholder="Contoh: IF-301"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="add_subj_name" class="block text-xs font-medium text-neutral-700">Nama Mata Kuliah</label>
                            <input
                                id="add_subj_name"
                                name="name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Contoh: Pemrograman Web Lanjut"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="add_subj_prodi" class="block text-xs font-medium text-neutral-700">Program Studi (Opsional)</label>
                            <input
                                id="add_subj_prodi"
                                name="study_program"
                                type="text"
                                maxlength="100"
                                placeholder="Contoh: Teknik Informatika"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="addModalOpen = false" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50">
                                Batal
                            </button>
                            <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800">
                                Simpan Mata Kuliah
                            </button>
                        </div>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.master-data.semesters.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="add_sem_name" class="block text-xs font-medium text-neutral-700">Nama Semester</label>
                            <input
                                id="add_sem_name"
                                name="name"
                                type="text"
                                required
                                maxlength="50"
                                placeholder="Contoh: Semester 9"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="add_sem_order" class="block text-xs font-medium text-neutral-700">Nomor Urut</label>
                            <input
                                id="add_sem_order"
                                name="order_number"
                                type="number"
                                required
                                min="1"
                                max="255"
                                value="{{ $semesters->count() + 1 }}"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="addModalOpen = false" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50">
                                Batal
                            </button>
                            <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800">
                                Simpan Semester
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- EDIT MODAL --}}
        <div
            x-show="editModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-master-data-title"
        >
            <div @click.outside="editModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="edit-master-data-title" class="text-base font-semibold text-neutral-900">
                    Edit Master Data
                </h2>

                <form method="POST" :action="editAction" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="is_active" :value="editForm.is_active ? 1 : 0">

                    <template x-if="editType === 'categories'">
                        <div class="space-y-4">
                            <div>
                                <label for="edit_cat_name" class="block text-xs font-medium text-neutral-700">Nama Kategori</label>
                                <input
                                    id="edit_cat_name"
                                    name="name"
                                    type="text"
                                    required
                                    maxlength="100"
                                    x-model="editForm.name"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_cat_sort" class="block text-xs font-medium text-neutral-700">Urutan</label>
                                    <input
                                        id="edit_cat_sort"
                                        name="sort_order"
                                        type="number"
                                        min="0"
                                        max="255"
                                        x-model="editForm.sort_order"
                                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="edit_cat_icon" class="block text-xs font-medium text-neutral-700">Ikon</label>
                                    <input
                                        id="edit_cat_icon"
                                        name="icon"
                                        type="text"
                                        maxlength="50"
                                        x-model="editForm.icon"
                                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                    >
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="editType === 'subjects'">
                        <div class="space-y-4">
                            <div>
                                <label for="edit_subj_code" class="block text-xs font-medium text-neutral-700">Kode Mata Kuliah (Opsional)</label>
                                <input
                                    id="edit_subj_code"
                                    name="code"
                                    type="text"
                                    maxlength="30"
                                    x-model="editForm.code"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="edit_subj_name" class="block text-xs font-medium text-neutral-700">Nama Mata Kuliah</label>
                                <input
                                    id="edit_subj_name"
                                    name="name"
                                    type="text"
                                    required
                                    maxlength="150"
                                    x-model="editForm.name"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="edit_subj_prodi" class="block text-xs font-medium text-neutral-700">Program Studi (Opsional)</label>
                                <input
                                    id="edit_subj_prodi"
                                    name="study_program"
                                    type="text"
                                    maxlength="100"
                                    x-model="editForm.study_program"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                        </div>
                    </template>

                    <template x-if="editType === 'semesters'">
                        <div class="space-y-4">
                            <div>
                                <label for="edit_sem_name" class="block text-xs font-medium text-neutral-700">Nama Semester</label>
                                <input
                                    id="edit_sem_name"
                                    name="name"
                                    type="text"
                                    required
                                    maxlength="50"
                                    x-model="editForm.name"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="edit_sem_order" class="block text-xs font-medium text-neutral-700">Nomor Urut</label>
                                <input
                                    id="edit_sem_order"
                                    name="order_number"
                                    type="number"
                                    required
                                    min="1"
                                    max="255"
                                    x-model="editForm.order_number"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                                >
                            </div>
                        </div>
                    </template>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="editModalOpen = false" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50">
                            Batal
                        </button>
                        <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- DESTRUCTIVE DELETE MODAL (No window.confirm) --}}
        <div
            x-show="deleteModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-master-data-title"
        >
            <div @click.outside="deleteModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="delete-master-data-title" class="text-base font-semibold text-neutral-900">
                    Hapus Master Data?
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-neutral-600">
                    Anda akan menghapus <strong x-text="deleteLabel"></strong> secara permanen dari sistem.
                </p>

                <template x-if="deleteUsageCount > 0">
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Data ini masih dipakai oleh <strong x-text="deleteUsageCount"></strong> arsip (termasuk di Sampah). Sistem akan menolak penghapusan untuk menjaga integritas arsip — gunakan tombol <strong>Nonaktifkan</strong> bila ingin menyembunyikannya dari formulir unggah.
                    </div>
                </template>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                    >
                        Batal
                    </button>
                    <form method="POST" :action="deleteAction">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                        >
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
