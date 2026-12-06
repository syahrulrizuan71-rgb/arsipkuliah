@extends('layouts.admin')

@section('title', 'Laporan Arsip Publik — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Laporan Arsip')

@section('content')
    @php
        $segmentedTabs = collect([
            \App\Enums\ReportStatus::Pending->value => [
                'label' => 'Menunggu',
                'count' => $counts[\App\Enums\ReportStatus::Pending->value] ?? 0,
            ],
            \App\Enums\ReportStatus::Dismissed->value => [
                'label' => 'Ditolak',
                'count' => $counts[\App\Enums\ReportStatus::Dismissed->value] ?? 0,
            ],
            \App\Enums\ReportStatus::ActionTaken->value => [
                'label' => 'Tindakan Diambil',
                'count' => $counts[\App\Enums\ReportStatus::ActionTaken->value] ?? 0,
            ],
        ])->map(fn (array $info, string $key): array => [
            'label' => $info['label'],
            'count' => $info['count'],
            'url' => route('admin.reports.index', ['status' => $key]),
            'active' => $status === $key,
        ])->values()->all();
    @endphp

    <div class="space-y-6">
        {{-- Status Tabs --}}
        <x-segmented-tabs :items="$segmentedTabs" />

        {{-- Listing --}}
        <section class="rounded-xl border border-neutral-200 bg-white">
            @if ($reports->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada laporan arsip</p>
                    <p class="mt-1 text-xs text-neutral-500">
                        Belum ada laporan pada kategori status ini.
                    </p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Arsip &amp; Pemilik</th>
                                <th class="px-6 py-3">Pelapor</th>
                                <th class="px-6 py-3">Alasan</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3">Tanggal</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($reports as $report)
                                @php
                                    $statusBadgeClass = match ($report->status) {
                                        \App\Enums\ReportStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                        \App\Enums\ReportStatus::ActionTaken => 'border-red-200 bg-red-50 text-red-700',
                                        default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-neutral-900">{{ $report->archive?->title ?? 'Arsip Dihapus' }}</p>
                                        <p class="text-xs text-neutral-500">
                                            Pemilik: {{ $report->archive?->user?->name ?? '-' }}
                                            @if ($report->archive?->category)
                                                · {{ $report->archive->category->name }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-neutral-700">
                                        {{ $report->reporter?->name ?? 'Akun Dihapus' }}
                                    </td>
                                    <td class="px-6 py-4 text-xs text-neutral-700">
                                        {{ $reasonLabels[$report->reason_category] ?? $report->reason_category }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $statusBadgeClass }}">
                                            {{ $report->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-neutral-500">
                                        {{ $report->created_at?->format('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a
                                            href="{{ route('admin.reports.show', $report) }}"
                                            class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                        >
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($reports as $report)
                        @php
                            $statusBadgeClass = match ($report->status) {
                                \App\Enums\ReportStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                \App\Enums\ReportStatus::ActionTaken => 'border-red-200 bg-red-50 text-red-700',
                                default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                            };
                        @endphp
                        <div class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-neutral-900">{{ $report->archive?->title ?? 'Arsip Dihapus' }}</p>
                                    <p class="text-xs text-neutral-500">
                                        Pemilik: {{ $report->archive?->user?->name ?? '-' }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $statusBadgeClass }}">
                                    {{ $report->status->label() }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-xs text-neutral-500">
                                <div class="min-w-0">
                                    <p class="truncate text-neutral-700">{{ $reasonLabels[$report->reason_category] ?? $report->reason_category }}</p>
                                    <p>Pelapor: {{ $report->reporter?->name ?? 'Akun Dihapus' }} · {{ $report->created_at?->format('d M Y') }}</p>
                                </div>
                                <a
                                    href="{{ route('admin.reports.show', $report) }}"
                                    class="shrink-0 rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700"
                                >
                                    Tinjau
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($reports->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-3">
                        {{ $reports->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
