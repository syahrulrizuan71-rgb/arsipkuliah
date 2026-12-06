@extends('layouts.admin')

@section('title', 'Audit Log Sistem — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Audit Log')

@section('content')
    @php
        $hasActiveFilter = $filters['q'] !== '' || $filters['action'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '';
        $secondaryFilterCount = ($filters['action'] !== '' ? 1 : 0) + ($filters['date_from'] !== '' ? 1 : 0) + ($filters['date_to'] !== '' ? 1 : 0);
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- Compact Collapsible Search + Filter Bar --}}
        <form
            method="GET"
            action="{{ route('admin.audit-logs.index') }}"
            data-live-search-form
            x-data="{ filtersOpen: false }"
            class="flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-2.5 sm:p-4 lg:flex-row lg:flex-wrap lg:items-end"
        >
            <div class="flex w-full items-center gap-2 lg:flex-1 lg:min-w-50">
                <div class="min-w-0 flex-1">
                    <label for="audit_q" class="sr-only lg:not-sr-only lg:block lg:text-[11px] lg:font-medium lg:text-neutral-500">Pencarian</label>
                    <div class="relative lg:mt-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </span>
                        <input
                            id="audit_q"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            autocomplete="off"
                            placeholder="Cari awalan deskripsi, aksi, atau pengguna..."
                            class="block w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                        >
                    </div>
                </div>

                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    :class="filtersOpen || {{ $secondaryFilterCount }} > 0
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                        : 'border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50'"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium transition lg:hidden"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                    </svg>
                    <span>Filter</span>
                    @if ($secondaryFilterCount > 0)
                        <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-neutral-900 px-1 text-[10px] font-semibold text-white">
                            {{ $secondaryFilterCount }}
                        </span>
                    @endif
                </button>
            </div>

            <div
                :class="filtersOpen ? 'flex' : 'hidden lg:flex'"
                class="flex-wrap items-end gap-2.5 lg:gap-3"
            >
                <div class="w-full lg:w-48">
                    <label for="audit_action" class="block text-[11px] font-medium text-neutral-500">Aksi</label>
                    <select
                        id="audit_action"
                        name="action"
                        class="mt-1 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                    >
                        <option value="">Semua Aksi</option>
                        @foreach ($availableActions as $actionOption)
                            <option value="{{ $actionOption }}" @selected($filters['action'] === $actionOption)>
                                {{ $actionOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid w-full grid-cols-2 gap-2.5 lg:flex lg:w-auto lg:gap-3">
                    <div class="lg:w-36">
                        <label for="audit_date_from" class="block text-[11px] font-medium text-neutral-500">Dari Tanggal</label>
                        <input
                            id="audit_date_from"
                            type="date"
                            name="date_from"
                            value="{{ $filters['date_from'] }}"
                            class="mt-1 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-700 focus:border-neutral-900 focus:outline-none"
                        >
                    </div>

                    <div class="lg:w-36">
                        <label for="audit_date_to" class="block text-[11px] font-medium text-neutral-500">Sampai Tanggal</label>
                        <input
                            id="audit_date_to"
                            type="date"
                            name="date_to"
                            value="{{ $filters['date_to'] }}"
                            class="mt-1 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-700 focus:border-neutral-900 focus:outline-none"
                        >
                    </div>
                </div>

                <div class="flex w-full items-center gap-2 lg:w-auto">
                    <button
                        type="submit"
                        class="flex-1 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 lg:flex-initial"
                    >
                        Terapkan Filter
                    </button>
                    @if ($hasActiveFilter)
                        <a
                            href="{{ route('admin.audit-logs.index') }}"
                            class="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-medium text-neutral-600 transition hover:bg-neutral-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Listing --}}
        <section data-live-search-results class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
            @if ($logs->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada catatan audit</p>
                    <p class="mt-1 text-xs text-neutral-500">
                        Belum ada aktivitas yang cocok dengan filter yang dipilih.
                    </p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full table-fixed text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="w-44 py-3 pr-3 pl-6">Waktu</th>
                                <th class="w-48 px-3 py-3">Pelaku</th>
                                <th class="w-48 px-3 py-3">Aksi</th>
                                <th class="px-3 py-3">Deskripsi</th>
                                <th class="w-36 py-3 pr-6 pl-3 text-right">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="whitespace-nowrap py-3.5 pr-3 pl-6 text-xs text-neutral-500">
                                        {{ $log->created_at?->format('d M Y, H:i:s') }} WIB
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($log->user)
                                            <p class="truncate text-xs font-medium text-neutral-900" title="{{ $log->user->name }}">{{ $log->user->name }}</p>
                                            <p class="truncate text-[11px] text-neutral-500" title="{{ $log->user->email }}">{{ $log->user->email }}</p>
                                        @else
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-600">
                                                Sistem Otomatis
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span
                                            class="inline-block max-w-full truncate rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 align-bottom font-mono text-[11px] text-neutral-700"
                                            title="{{ $log->action }}"
                                        >
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="wrap-break-word px-3 py-3.5 text-xs text-neutral-700">
                                        {{ $log->description }}
                                    </td>
                                    <td class="py-3.5 pr-6 pl-3 text-right font-mono text-xs text-neutral-500">
                                        <span
                                            class="inline-block max-w-full truncate align-bottom"
                                            title="{{ $log->ip_address ?? '-' }}"
                                        >
                                            {{ $log->ip_address ?? '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($logs as $log)
                        <div class="space-y-1.5 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 font-mono text-[11px] text-neutral-700">
                                    {{ $log->action }}
                                </span>
                                <span class="text-[11px] text-neutral-500">
                                    {{ $log->created_at?->format('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <p class="wrap-break-word text-xs text-neutral-800">{{ $log->description }}</p>
                            <div class="flex items-center justify-between gap-3 text-[11px] text-neutral-500">
                                <span class="min-w-0 truncate">{{ $log->user?->name ?? 'Sistem Otomatis' }}</span>
                                <span
                                    class="max-w-36 shrink-0 truncate font-mono"
                                    title="{{ $log->ip_address ?? '-' }}"
                                >
                                    {{ $log->ip_address ?? '-' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
