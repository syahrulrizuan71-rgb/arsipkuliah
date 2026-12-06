@extends('layouts.student')

@section('title', 'Pengaturan Akun — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Pengaturan')

@section('content')
    <div class="space-y-6">
        {{-- Tabs --}}
        <div class="border-b border-neutral-200">
            <nav class="sidebar-scroll -mb-px flex gap-5 overflow-x-auto whitespace-nowrap sm:gap-6" aria-label="Tab Pengaturan">
                <a
                    href="{{ route('student.settings', ['tab' => 'profile']) }}"
                    @class([
                        'shrink-0 border-b-2 pb-3 text-xs font-medium transition sm:text-sm',
                        'border-neutral-900 text-neutral-900' => $tab === 'profile',
                        'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700' => $tab !== 'profile',
                    ])
                >
                    Profil &amp; Password
                </a>
                <a
                    href="{{ route('student.settings', ['tab' => 'activity']) }}"
                    @class([
                        'shrink-0 border-b-2 pb-3 text-xs font-medium transition sm:text-sm',
                        'border-neutral-900 text-neutral-900' => $tab === 'activity',
                        'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700' => $tab !== 'activity',
                    ])
                >
                    Riwayat Aktivitas
                </a>
                <a
                    href="{{ route('student.settings', ['tab' => 'reports']) }}"
                    @class([
                        'inline-flex shrink-0 items-center gap-2 border-b-2 pb-3 text-xs font-medium transition sm:text-sm',
                        'border-neutral-900 text-neutral-900' => $tab === 'reports',
                        'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700' => $tab !== 'reports',
                    ])
                >
                    <span>Laporan Saya</span>
                    @if (($unreadReportRepliesCount ?? 0) > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-700">
                            {{ $unreadReportRepliesCount }}
                        </span>
                    @elseif (($myReportsCount ?? 0) > 0)
                        <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-600">
                            {{ $myReportsCount }}
                        </span>
                    @endif
                </a>
            </nav>
        </div>

        @if ($tab === 'profile')
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- Profile Form --}}
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Informasi Profil</h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        NIM, Email, dan Status akun dikelola oleh sistem dan tidak dapat diubah sendiri.
                    </p>

                    <form method="POST" action="{{ route('student.settings.profile') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        {{-- Avatar with live preview --}}
                        @php
                            $profileInitials = collect(explode(' ', trim($user->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp
                        <div
                            x-data="{
                                previewUrl: @js($user->avatar_path ? route('student.profile.avatar') : null),
                                handleAvatar(event) {
                                    const file = event.target.files[0];
                                    if (!file) return;
                                    this.previewUrl = URL.createObjectURL(file);
                                }
                            }"
                            class="flex items-center gap-4"
                        >
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="{{ $user->name }}" class="h-14 w-14 rounded-full border border-neutral-200 object-cover">
                            </template>
                            <template x-if="!previewUrl">
                                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-neutral-900 text-sm font-semibold text-white">
                                    {{ $profileInitials }}
                                </span>
                            </template>

                            <div>
                                <label
                                    for="avatar"
                                    class="inline-flex cursor-pointer items-center rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                >
                                    Ganti Foto Profil
                                </label>
                                <input
                                    id="avatar"
                                    name="avatar"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    @change="handleAvatar($event)"
                                    class="sr-only"
                                >
                                <p class="mt-1 text-[11px] text-neutral-500">JPG, PNG, atau WEBP · Maks. 2 MB</p>
                                @error('avatar')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="name" class="block text-sm font-medium text-neutral-700">
                                    Nama Lengkap
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name', $user->name) }}"
                                    required
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none"
                                >
                                @error('name')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="gender" class="block text-sm font-medium text-neutral-700">
                                    Jenis Kelamin
                                </label>
                                <select
                                    id="gender"
                                    name="gender"
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none"
                                >
                                    <option value="male" @selected(old('gender', $profile?->gender ?? 'male') === 'male')>Laki-laki</option>
                                    <option value="female" @selected(old('gender', $profile?->gender) === 'female')>Perempuan</option>
                                </select>
                                @error('gender')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="readonly_nim" class="block text-sm font-medium text-neutral-700">NIM</label>
                                <input
                                    id="readonly_nim"
                                    type="text"
                                    value="{{ $profile?->nim ?? '-' }}"
                                    disabled
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3.5 py-2 text-sm text-neutral-500"
                                >
                            </div>

                            <div>
                                <p class="block text-sm font-medium text-neutral-700">Status Akun</p>
                                <div class="mt-1.5 flex h-9.5 items-center">
                                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                        {{ $user->status->label() }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="readonly_email" class="block text-sm font-medium text-neutral-700">Email</label>
                            <input
                                id="readonly_email"
                                type="email"
                                value="{{ $user->email }}"
                                disabled
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3.5 py-2 text-sm text-neutral-500"
                            >
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="readonly_study_program" class="block text-sm font-medium text-neutral-700">Program Studi</label>
                                <input
                                    id="readonly_study_program"
                                    type="text"
                                    value="{{ $profile?->study_program ?? '-' }}"
                                    disabled
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3.5 py-2 text-sm text-neutral-500"
                                >
                            </div>

                            <div>
                                <label for="readonly_cohort_year" class="block text-sm font-medium text-neutral-700">Angkatan</label>
                                <input
                                    id="readonly_cohort_year"
                                    type="text"
                                    value="{{ $profile?->cohort_year ?? '-' }}"
                                    disabled
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3.5 py-2 text-sm text-neutral-500"
                                >
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800"
                            >
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Password Form --}}
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Ubah Password</h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        Gunakan password minimal 8 karakter untuk menjaga keamanan akun arsip Anda.
                    </p>

                    <form method="POST" action="{{ route('student.settings.password') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="block text-sm font-medium text-neutral-700">
                                Password Lama
                            </label>
                            <x-password-input
                                id="current_password"
                                name="current_password"
                                autocomplete="current-password"
                                size="sm"
                            />
                            @error('current_password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-neutral-700">
                                Password Baru
                            </label>
                            <x-password-input
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Min. 8 karakter"
                                size="sm"
                            />
                            @error('password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-neutral-700">
                                Konfirmasi Password Baru
                            </label>
                            <x-password-input
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                size="sm"
                            />
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800"
                            >
                                Perbarui Password
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        @elseif ($tab === 'activity')
            {{-- Activity History Tab --}}
            <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-neutral-800">Riwayat Aktivitas Pribadi</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Catatan aktivitas terbaru pada akun Anda.
                    </p>
                </div>

                @if ($activities->isEmpty())
                    <div class="p-8 text-center text-sm text-neutral-500">
                        Belum ada aktivitas yang tercatat.
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full table-fixed text-left text-sm">
                            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                                <tr>
                                    <th class="py-3 pr-3 pl-6">Aktivitas</th>
                                    <th class="w-48 px-3 py-3">Aksi</th>
                                    <th class="w-36 px-3 py-3">IP Address</th>
                                    <th class="w-44 py-3 pr-6 pl-3 text-right">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($activities as $activity)
                                    <tr>
                                        <td class="wrap-break-word py-3.5 pr-3 pl-6 text-neutral-800">
                                            {{ $activity->description }}
                                        </td>
                                        <td class="px-3 py-3.5">
                                            <span
                                                class="inline-block max-w-full truncate rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 align-bottom font-mono text-xs text-neutral-600"
                                                title="{{ $activity->action }}"
                                            >
                                                {{ $activity->action }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3.5 font-mono text-xs text-neutral-500">
                                            <span
                                                class="inline-block max-w-full truncate align-bottom"
                                                title="{{ $activity->ip_address ?? '-' }}"
                                            >
                                                {{ $activity->ip_address ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap py-3.5 pr-6 pl-3 text-right text-xs text-neutral-500">
                                            {{ $activity->created_at?->format('d M Y, H:i') }} WIB
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Stacked Cards (No Horizontal Overflow) --}}
                    <div class="divide-y divide-neutral-200 md:hidden">
                        @foreach ($activities as $activity)
                            <div class="space-y-1.5 p-4">
                                <p class="text-sm text-neutral-800">{{ $activity->description }}</p>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-neutral-500">
                                    <span class="rounded border border-neutral-200 bg-neutral-50 px-1.5 py-0.5 font-mono text-[11px]">
                                        {{ $activity->action }}
                                    </span>
                                    <span>{{ $activity->created_at?->format('d M Y, H:i') }} WIB</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($activities->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-3">
                            {{ $activities->links() }}
                        </div>
                    @endif
                @endif
            </section>
        @else
            {{-- My Reports Tab (Closed-loop Admin Moderation Feedback) --}}
            <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-neutral-800">Riwayat Laporan Saya</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Pantau status peninjauan dan catatan tanggapan Administrator atas laporan arsip publik yang Anda kirim.
                    </p>
                </div>

                @if ($reports->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-neutral-700">Belum ada laporan dikirim</p>
                        <p class="mt-1 text-xs text-neutral-500">
                            Laporan yang Anda kirim terhadap arsip publik akan tampil di sini beserta hasil peninjauan Administrator.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-neutral-200">
                        @foreach ($reports as $report)
                            @php
                                $badgeClass = match ($report->status) {
                                    \App\Enums\ReportStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                    \App\Enums\ReportStatus::ActionTaken => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                                };
                                $canViewArchive = $report->archive !== null && $user->can('view', $report->archive);
                            @endphp
                            <div class="space-y-3 p-5 sm:px-6">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $badgeClass }}">
                                                {{ $report->status->label() }}
                                            </span>
                                            <span class="text-xs text-neutral-500">
                                                {{ $reasonLabels[$report->reason_category] ?? $report->reason_category }}
                                                · {{ $report->created_at?->format('d M Y, H:i') }} WIB
                                            </span>
                                        </div>

                                        <div class="mt-1.5">
                                            @if ($canViewArchive)
                                                <a
                                                    href="{{ route('student.archives.show', $report->archive) }}"
                                                    class="text-sm font-semibold text-neutral-900 underline-offset-4 hover:underline"
                                                >
                                                    {{ $report->archive->title }}
                                                </a>
                                            @else
                                                <p class="text-sm font-semibold text-neutral-800">
                                                    {{ $report->archive?->title ?? 'Arsip telah dihapus' }}
                                                    <span class="ml-1 text-xs font-normal text-neutral-400">(tidak lagi publik)</span>
                                                </p>
                                            @endif
                                        </div>

                                        @if ($report->description)
                                            <p class="mt-1 wrap-break-word text-xs text-neutral-600">
                                                Laporan Anda: "{{ $report->description }}"
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                @if ($report->status === \App\Enums\ReportStatus::Pending)
                                    <div class="rounded-lg border border-amber-200/70 bg-amber-50/50 px-3.5 py-2.5 text-xs text-amber-800">
                                        Laporan Anda sedang menunggu peninjauan Administrator.
                                    </div>
                                @else
                                    <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-3.5 py-3 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold text-neutral-800">Tanggapan Administrator</span>
                                            @if ($report->handled_at)
                                                <span class="text-[11px] text-neutral-500">
                                                    {{ $report->handled_at->format('d M Y, H:i') }} WIB
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 wrap-break-word whitespace-pre-line text-neutral-700">
                                            @if ($report->admin_note)
                                                {{ $report->admin_note }}
                                            @elseif ($report->status === \App\Enums\ReportStatus::ActionTaken)
                                                Arsip yang Anda laporkan telah ditindaklanjuti (ditarik dari Katalog Publik) oleh Administrator.
                                            @else
                                                Laporan telah ditinjau Administrator dan dinyatakan tidak melanggar ketentuan.
                                            @endif
                                        </p>
                                    </div>
                                @endif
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
        @endif
    </div>
@endsection
