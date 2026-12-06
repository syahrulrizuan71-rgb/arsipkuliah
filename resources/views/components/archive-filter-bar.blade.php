@props([
    'action',
    'filters',
    'subjects',
    'semesters',
    'studyPrograms' => null,
    'searchId' => 'filter_q',
    'subjectId' => 'filter_subject_id',
    'semesterId' => 'filter_semester_id',
    'studyProgramId' => 'filter_study_program',
    'sortId' => 'filter_sort',
    'searchPlaceholder' => 'Cari judul atau mata kuliah...',
    'searchAriaLabel' => 'Cari judul atau mata kuliah',
])

@php
    $showStudyProgram = $studyPrograms !== null && $studyPrograms->isNotEmpty();
    $selectedStudyProgram = trim((string) ($filters['study_program'] ?? ''));
    $secondaryFilterCount = ($filters['subject_id'] !== null ? 1 : 0)
        + ($filters['semester_id'] !== null ? 1 : 0)
        + ($selectedStudyProgram !== '' ? 1 : 0)
        + ($filters['sort'] !== 'latest' ? 1 : 0);
@endphp

<form
    method="GET"
    action="{{ $action }}"
    data-live-search-form
    x-data="{ filtersOpen: false, activeFilterCount: {{ $secondaryFilterCount }} }"
    @arsip-filter-count-updated.window="activeFilterCount = $event.detail.count"
    class="grid grid-cols-1 gap-2.5 rounded-xl border border-neutral-200 bg-white p-2.5 sm:p-3.5 md:grid-cols-12"
>
    @if ($filters['category_id'] !== null)
        <input type="hidden" name="category_id" value="{{ $filters['category_id'] }}">
    @endif

    {{-- Search + Mobile Filter Toggle Row --}}
    <div @class([
        'flex items-center gap-2',
        'md:col-span-3' => $showStudyProgram,
        'md:col-span-4' => ! $showStudyProgram,
    ])>
        <div class="relative min-w-0 flex-1">
            <label for="{{ $searchId }}" class="sr-only">{{ $searchAriaLabel }}</label>
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
            </span>
            <input
                id="{{ $searchId }}"
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                autocomplete="off"
                placeholder="{{ $searchPlaceholder }}"
                class="block w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
            >
        </div>

        <button
            type="button"
            @click="filtersOpen = !filtersOpen"
            :aria-expanded="filtersOpen.toString()"
            :class="filtersOpen || activeFilterCount > 0
                ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                : 'border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50'"
            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium transition md:hidden"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
            </svg>
            <span>Filter</span>
            <span
                x-show="activeFilterCount > 0"
                x-cloak
                x-text="activeFilterCount"
                class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-neutral-900 px-1 text-[10px] font-semibold text-white"
            ></span>
        </button>
    </div>

    {{-- Secondary Filters (Collapsed on mobile unless toggled, always inline on md+/lg+) --}}
    <div
        :class="filtersOpen ? 'grid' : 'hidden md:grid'"
        @class([
            'grid-cols-1 gap-2 sm:grid-cols-2 md:gap-2.5',
            'md:col-span-8 md:grid-cols-4' => $showStudyProgram,
            'md:col-span-7 md:grid-cols-7' => ! $showStudyProgram,
        ])
    >
        <div @class(['sm:col-span-1 md:col-span-1' => $showStudyProgram, 'sm:col-span-2 md:col-span-3' => ! $showStudyProgram])>
            <label for="{{ $subjectId }}" class="sr-only">Filter Mata Kuliah</label>
            <select
                id="{{ $subjectId }}"
                name="subject_id"
                data-live-filter-select
                class="block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
            >
                <option value="">Semua Mata Kuliah</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected($filters['subject_id'] === $subject->id)>
                        {{ $subject->name }}
                    </option>
                @endforeach
            </select>
        </div>

        @if ($showStudyProgram)
            <div>
                <label for="{{ $studyProgramId }}" class="sr-only">Filter Program Studi</label>
                <select
                    id="{{ $studyProgramId }}"
                    name="study_program"
                    data-live-filter-select
                    class="block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                >
                    <option value="">Semua Prodi</option>
                    @foreach ($studyPrograms as $program)
                        <option value="{{ $program }}" @selected($selectedStudyProgram === $program)>
                            {{ $program }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div @class([
            'grid grid-cols-2 gap-2 md:gap-2.5',
            'sm:col-span-2 md:col-span-2 md:grid-cols-2' => $showStudyProgram,
            'sm:col-span-2 md:col-span-4' => ! $showStudyProgram,
        ])>
            <div>
                <label for="{{ $semesterId }}" class="sr-only">Filter Semester</label>
                <select
                    id="{{ $semesterId }}"
                    name="semester_id"
                    data-live-filter-select
                    class="block w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none sm:px-3"
                >
                    <option value="">Semua Semester</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($filters['semester_id'] === $semester->id)>
                            {{ $semester->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="{{ $sortId }}" class="sr-only">Urutkan</label>
                <select
                    id="{{ $sortId }}"
                    name="sort"
                    data-live-filter-select
                    class="block w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none sm:px-3"
                >
                    <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
                    <option value="most_downloaded" @selected($filters['sort'] === 'most_downloaded')>Paling Banyak Diunduh</option>
                    <option value="title_asc" @selected($filters['sort'] === 'title_asc')>Judul A–Z</option>
                    <option value="title_desc" @selected($filters['sort'] === 'title_desc')>Judul Z–A</option>
                    <option value="size_desc" @selected($filters['sort'] === 'size_desc')>Ukuran Terbesar</option>
                </select>
            </div>
        </div>
    </div>

    <div class="hidden items-center md:col-span-1 md:flex">
        <button
            type="submit"
            class="w-full rounded-lg bg-neutral-900 px-3 py-2 text-xs font-medium text-white transition hover:bg-neutral-800"
        >
            Cari
        </button>
    </div>
</form>
