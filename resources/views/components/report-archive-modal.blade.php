@php
    $reopenReportModal = old('_form') === 'report_archive'
        && ($errors->has('description') || $errors->has('reason_category'));
    $moderationConfig = \App\Support\ProfanityFilter::clientConfig();
    $initialServerError = $reopenReportModal
        ? (string) ($errors->first('description') ?: $errors->first('reason_category'))
        : '';
@endphp

<div
    x-data="{
        open: @js($reopenReportModal),
        submitting: false,
        actionUrl: @js($reopenReportModal ? (string) old('_report_action', '') : ''),
        archiveTitle: @js($reopenReportModal ? (string) old('_report_title', '') : ''),
        reason: @js($reopenReportModal ? (string) old('reason_category', 'spam') : 'spam'),
        description: @js($reopenReportModal ? (string) old('description', '') : ''),
        serverError: @js($initialServerError),
        profanityChecker: null,
        init() {
            if (typeof window.arsipCreateProfanityChecker === 'function') {
                this.profanityChecker = window.arsipCreateProfanityChecker(@js($moderationConfig));
            }
        },
        get hasProfanity() {
            return this.profanityChecker ? this.profanityChecker(this.description) : false;
        },
        openModal(detail) {
            this.actionUrl = detail?.url || '';
            this.archiveTitle = detail?.title || '';
            this.reason = 'spam';
            this.description = '';
            this.serverError = '';
            this.submitting = false;
            this.open = true;
        }
    }"
    @open-report-modal.window="openModal($event.detail)"
    @keydown.escape.window="if (!submitting) open = false"
    x-show="open"
    x-transition.opacity
    style="display: none;"
    class="!mt-0 fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="report-modal-title"
>
    <div @click.outside="if (!submitting) open = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-5 shadow-xl sm:p-6">
        <div class="flex items-start justify-between gap-3 border-b border-neutral-200 pb-4">
            <div class="min-w-0">
                <h2 id="report-modal-title" class="text-base font-semibold text-neutral-900">
                    Laporkan Arsip Publik
                </h2>
                <p class="mt-1 truncate text-xs text-neutral-500">
                    Arsip: <strong class="text-neutral-800" x-text="archiveTitle"></strong>
                </p>
            </div>
            <button
                type="button"
                @click="if (!submitting) open = false"
                class="shrink-0 rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700"
                aria-label="Tutup modal laporan"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <form
            method="POST"
            :action="actionUrl"
            @submit="if (hasProfanity) { $event.preventDefault(); return; } submitting = true;"
            class="mt-4 space-y-4"
        >
            @csrf
            <input type="hidden" name="_form" value="report_archive">
            <input type="hidden" name="_report_action" :value="actionUrl">
            <input type="hidden" name="_report_title" :value="archiveTitle">

            <div>
                <label for="report_reason_category" class="block text-sm font-medium text-neutral-700">
                    Alasan Pelaporan <span class="text-red-500">*</span>
                </label>
                <select
                    id="report_reason_category"
                    name="reason_category"
                    x-model="reason"
                    required
                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                >
                    @foreach (\App\Services\ModerationService::REASON_LABELS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="report_description" class="block text-sm font-medium text-neutral-700">
                        Penjelasan Tambahan
                        <span x-show="reason === 'other'" class="text-red-500">*</span>
                        <span x-show="reason !== 'other'" class="font-normal text-neutral-400">(opsional)</span>
                    </label>
                    <span class="text-[11px] text-neutral-400 tabular-nums" x-text="description.length + ' / 1000'">0 / 1000</span>
                </div>
                <textarea
                    id="report_description"
                    name="description"
                    x-model="description"
                    @input="serverError = ''"
                    :required="reason === 'other'"
                    :aria-invalid="(hasProfanity || Boolean(serverError)).toString()"
                    :class="(hasProfanity || serverError) ? 'border-red-500 focus:border-red-500' : 'border-neutral-200 focus:border-neutral-900'"
                    rows="3"
                    maxlength="1000"
                    placeholder="Jelaskan secara singkat mengapa arsip ini perlu ditinjau Administrator..."
                    class="mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none"
                ></textarea>

                <div
                    x-show="hasProfanity"
                    style="display: none;"
                    role="alert"
                    class="mt-2 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                >
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                    </svg>
                    <p class="leading-relaxed">
                        <strong>Peringatan:</strong> Terindikasi penggunaan bahasa yang tidak sopan. Mohon gunakan kata-kata yang baik dan objektif sebelum mengirim laporan.
                    </p>
                </div>

                <p
                    x-show="!hasProfanity && serverError"
                    x-text="serverError"
                    style="display: none;"
                    role="alert"
                    class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                ></p>
            </div>

            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                Setelah dilaporkan, status arsip akan masuk antrean peninjauan moderasi Administrator.
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-neutral-200 pt-4 sm:flex-row sm:items-center sm:justify-end sm:gap-2.5">
                <button
                    type="button"
                    @click="if (!submitting) open = false"
                    class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 sm:w-auto"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="submitting || hasProfanity"
                    class="w-full rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    <span x-text="submitting ? 'Mengirim...' : 'Kirim Laporan'">Kirim Laporan</span>
                </button>
            </div>
        </form>
    </div>
</div>
