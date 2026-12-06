import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Sanitize client-rendered HTML (e.g. from mammoth .docx conversion)
 * using a strict DOM allowlist to eliminate any XSS vector.
 */
function sanitizePreviewHtml(rawHtml) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(rawHtml || '', 'text/html');
    const blockedTags = ['script', 'iframe', 'object', 'embed', 'style', 'link', 'meta', 'base', 'form', 'input', 'button', 'textarea', 'select'];

    blockedTags.forEach((tag) => {
        doc.querySelectorAll(tag).forEach((el) => el.remove());
    });

    doc.body.querySelectorAll('*').forEach((el) => {
        Array.from(el.attributes).forEach((attr) => {
            const name = attr.name.toLowerCase();
            const value = String(attr.value || '').trim();

            if (name.startsWith('on') || name === 'style' || name === 'srcdoc') {
                el.removeAttribute(attr.name);
                return;
            }

            if (name === 'href' || name === 'src') {
                const lower = value.toLowerCase();
                const isSafeHref = name === 'href' && (lower.startsWith('http://') || lower.startsWith('https://') || lower.startsWith('mailto:') || lower.startsWith('#'));
                const isSafeSrc = name === 'src' && (lower.startsWith('data:image/') || lower.startsWith('https://') || lower.startsWith('http://'));
                if (!isSafeHref && !isSafeSrc) {
                    el.removeAttribute(attr.name);
                } else if (name === 'href' && (lower.startsWith('http://') || lower.startsWith('https://'))) {
                    el.setAttribute('target', '_blank');
                    el.setAttribute('rel', 'noopener noreferrer');
                }
            }
        });
    });

    return doc.body.innerHTML;
}

function formatExcelCell(value) {
    if (value === null || value === undefined) {
        return '';
    }
    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? '' : value.toLocaleDateString('id-ID');
    }
    if (typeof value === 'boolean') {
        return value ? 'TRUE' : 'FALSE';
    }

    return String(value);
}

/**
 * Copy text to clipboard reliably on both HTTPS/localhost and local HTTP domains
 * without ever falling back to an ugly native browser window.prompt dialog.
 */
window.arsipCopyText = async function (text) {
    if (!text) {
        return false;
    }

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Fall through to silent textarea copy below
        }
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.top = '-9999px';
        textarea.style.left = '-9999px';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        const copied = document.execCommand('copy');
        document.body.removeChild(textarea);
        return Boolean(copied);
    } catch {
        return false;
    }
};

window.arsipPreview = {
    async load(type, url) {
        if (!url || !type || type === 'none') {
            throw new Error('Format file ini belum mendukung pratinjau langsung di browser.');
        }

        if (type === 'pdf' || type === 'image') {
            return { type, url };
        }

        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (response.status === 403) {
            throw new Error('Anda tidak memiliki izin untuk melihat pratinjau file ini.');
        }

        if (!response.ok) {
            throw new Error('Gagal memuat pratinjau file. Silakan coba unduh file langsung.');
        }

        if (type === 'text' || type === 'zip') {
            return await response.json();
        }

        if (type === 'docx') {
            const arrayBuffer = await response.arrayBuffer();
            const mod = await import('mammoth/mammoth.browser.min.js');
            const mammoth = mod?.default?.convertToHtml ? mod.default : (mod?.convertToHtml ? mod : window.mammoth);

            if (!mammoth || typeof mammoth.convertToHtml !== 'function') {
                throw new Error('Renderer dokumen Word tidak tersedia.');
            }

            const result = await mammoth.convertToHtml({ arrayBuffer });
            const safeHtml = sanitizePreviewHtml(result.value || '');

            return {
                type: 'docx',
                html: safeHtml || '<p class="text-neutral-500">Dokumen ini tidak memiliki konten teks yang dapat ditampilkan.</p>',
            };
        }

        if (type === 'xlsx') {
            const blob = await response.blob();
            const { default: readXlsxFile } = await import('read-excel-file/browser');
            const rawSheets = await readXlsxFile(blob);
            const maxSheets = 10;
            const maxRows = 400;

            const sheets = (Array.isArray(rawSheets) ? rawSheets : []).slice(0, maxSheets).map((sheetObj, index) => {
                const rawRows = Array.isArray(sheetObj?.data) ? sheetObj.data : [];
                const truncated = rawRows.length > maxRows;
                const sliced = rawRows.slice(0, maxRows);
                const maxCols = Math.min(
                    50,
                    sliced.reduce((max, row) => Math.max(max, Array.isArray(row) ? row.length : 0), 0)
                );

                const rows = sliced.map((row) => {
                    const arr = Array.isArray(row) ? row : [];
                    const cells = [];
                    for (let c = 0; c < maxCols; c++) {
                        cells.push(formatExcelCell(arr[c]));
                    }
                    return cells;
                });

                return {
                    name: sheetObj?.sheet || `Sheet ${index + 1}`,
                    rows,
                    maxCols,
                    totalRows: rawRows.length,
                    truncated,
                };
            });

            return {
                type: 'xlsx',
                sheets,
            };
        }

        throw new Error('Tipe pratinjau tidak dikenali.');
    },
};

/**
 * Client-side profanity checker synced with backend config/moderation.php rules
 * to give instant inline feedback while typing report explanations.
 */
window.arsipCreateProfanityChecker = (config) => {
    const rawTerms = Array.isArray(config?.terms) ? config.terms : [];
    const leetMap = config?.leetMap && typeof config.leetMap === 'object' ? config.leetMap : {};

    const patterns = rawTerms
        .map((term) => String(term || '').trim().toLowerCase())
        .filter((term) => term !== '')
        .map((term) => {
            const escaped = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const body = term.includes(' ')
                ? escaped.replace(/\s+/g, '\\s+')
                : escaped + (term.length >= 4 ? '(?:nya|mu|ku)?' : '');

            return new RegExp('(?:^|[^a-z0-9])' + body + '(?=$|[^a-z0-9])', 'i');
        });

    const escapeLeetRegex = Object.keys(leetMap)
        .map((ch) => ch.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
        .join('');
    const leetRegex = escapeLeetRegex ? new RegExp('[' + escapeLeetRegex + ']', 'g') : null;

    return (text) => {
        if (!text || !String(text).trim() || patterns.length === 0) {
            return false;
        }

        const lower = String(text).toLowerCase();
        const compactRepeats = lower.replace(/([a-z])\1{2,}/g, '$1');

        const collapsedObfuscated = lower.replace(
            /(^|[^a-z0-9])([a-z0-9@!$](?:[.\-_*\/\s]+[a-z0-9@!$]){2,})(?=$|[^a-z0-9])/gi,
            (_, prefix, group) => prefix + group.replace(/[.\-_*\/\s]+/g, ''),
        );

        const interiorBang = collapsedObfuscated.replace(/([a-z0-9@403$57])!(?=[a-z0-9@403$57])/gi, '$1i');
        const leetNormalized = leetRegex
            ? interiorBang.replace(leetRegex, (ch) => leetMap[ch] ?? ch)
            : interiorBang;
        const compactLeet = leetNormalized.replace(/([a-z])\1{2,}/g, '$1');

        const variants = compactRepeats === compactLeet ? [compactRepeats] : [compactRepeats, compactLeet];

        return patterns.some((pattern) => variants.some((variant) => pattern.test(variant)));
    };
};

/**
 * Shared Alpine shell controller powering sidebar collapse state and lightweight
 * smart-polling notifications (pauses when browser tab is hidden, resumes on focus).
 */
window.arsipCreateLiveShell = ({ role, pollUrl, initialNotif = {}, pollIntervalMs = 12000 }) => ({
    sidebarOpen: false,
    sidebarCollapsed: localStorage.getItem('arsipkuliah_sidebar_collapsed') === 'true',
    notif: initialNotif || {},
    pollingBusy: false,
    pollingStopped: false,
    lastPollAt: Date.now(),
    _pollTimer: null,
    _wakeHandler: null,

    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('arsipkuliah_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
    },

    adminVerifTitle() {
        const count = Number(this.notif.pending_verifications || 0);
        return 'Verifikasi Mahasiswa' + (count > 0 ? ` (${count} menunggu)` : '');
    },

    adminVerifSubtext() {
        const count = Number(this.notif.pending_verifications || 0);
        return `${count} pendaftar menunggu persetujuan KTM.`;
    },

    adminReportsTitle() {
        const count = Number(this.notif.pending_reports || 0);
        return 'Laporan Arsip' + (count > 0 ? ` (${count} menunggu)` : '');
    },

    adminReportsSubtext() {
        const count = Number(this.notif.pending_reports || 0);
        return `${count} laporan menunggu keputusan moderasi.`;
    },

    adminBadgeText() {
        const total = Number(this.notif.total || 0);
        return total > 99 ? '99+' : String(total);
    },

    adminHeaderPillText() {
        return `${Number(this.notif.total || 0)} perlu ditinjau`;
    },

    studentSettingsTitle() {
        const count = Number(this.notif.unread_replies_count || 0);
        return 'Pengaturan' + (count > 0 ? ` (${count} balasan laporan baru)` : '');
    },

    studentBadgeText() {
        const total = Number(this.notif.total || 0);
        return total > 9 ? '9+' : String(total);
    },

    studentHeaderPillText() {
        return `${Number(this.notif.total || 0)} baru`;
    },

    init() {
        if (!pollUrl) {
            return;
        }

        this._pollTimer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.refreshNotifications();
            }
        }, pollIntervalMs);

        this._wakeHandler = () => {
            if (document.visibilityState === 'visible' && Date.now() - this.lastPollAt >= 4000) {
                this.refreshNotifications();
            }
        };

        document.addEventListener('visibilitychange', this._wakeHandler);
        window.addEventListener('focus', this._wakeHandler);
    },

    destroy() {
        if (this._pollTimer) {
            window.clearInterval(this._pollTimer);
            this._pollTimer = null;
        }
        if (this._wakeHandler) {
            document.removeEventListener('visibilitychange', this._wakeHandler);
            window.removeEventListener('focus', this._wakeHandler);
            this._wakeHandler = null;
        }
    },

    async refreshNotifications() {
        if (this.pollingBusy || this.pollingStopped || !pollUrl) {
            return;
        }

        this.pollingBusy = true;

        try {
            const response = await fetch(pollUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 403 || response.redirected) {
                this.pollingStopped = true;
                return;
            }

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.announceChanges(this.notif, data);
            this.notif = data;
            this.lastPollAt = Date.now();
        } catch {
            // Silent ignore on transient offline/network drops; next interval recovers.
        } finally {
            this.pollingBusy = false;
        }
    },

    announceChanges(previous, next) {
        if (role === 'admin') {
            const addedVerifs = Math.max(
                0,
                Number(next.pending_verifications || 0) - Number(previous.pending_verifications || 0),
            );
            const addedReports = Math.max(
                0,
                Number(next.pending_reports || 0) - Number(previous.pending_reports || 0),
            );

            if (addedVerifs > 0 && addedReports > 0) {
                this.$dispatch('notify', {
                    message: `Ada ${addedVerifs} verifikasi KTM dan ${addedReports} laporan arsip baru masuk.`,
                    type: 'info',
                });
            } else if (addedVerifs > 0) {
                this.$dispatch('notify', {
                    message: `Ada ${addedVerifs} pendaftar baru menunggu verifikasi KTM.`,
                    type: 'info',
                });
            } else if (addedReports > 0) {
                this.$dispatch('notify', {
                    message: `Ada ${addedReports} laporan arsip publik baru menunggu tinjauan.`,
                    type: 'info',
                });
            }

            return;
        }

        if (role === 'student') {
            const addedReplies = Math.max(
                0,
                Number(next.unread_replies_count || 0) - Number(previous.unread_replies_count || 0),
            );

            const previousArchives = new Map(
                (Array.isArray(previous.moderated_archives) ? previous.moderated_archives : []).map((item) => [
                    item.uuid,
                    Boolean(item.is_unpublished),
                ]),
            );

            const hasNewModeration = (Array.isArray(next.moderated_archives) ? next.moderated_archives : []).some(
                (item) => !previousArchives.has(item.uuid) || (Boolean(item.is_unpublished) && !previousArchives.get(item.uuid)),
            );

            if (addedReplies > 0) {
                this.$dispatch('notify', {
                    message: 'Administrator telah menanggapi laporan arsip Anda.',
                    type: 'info',
                });
            } else if (hasNewModeration) {
                this.$dispatch('notify', {
                    message: 'Status moderasi arsip Anda diperbarui oleh Administrator.',
                    type: 'info',
                });
            }
        }
    },
});

/**
 * Center the active tab strictly along its horizontal scroll container
 * without ever scrolling the outer viewport vertically.
 */
window.arsipCenterActiveTab = (container, selector) => {
    const active = container?.querySelector(selector);
    if (!container || !active || container.scrollWidth <= container.clientWidth) {
        return;
    }

    const containerRect = container.getBoundingClientRect();
    const activeRect = active.getBoundingClientRect();
    const delta = activeRect.left - containerRect.left - (containerRect.width - activeRect.width) / 2;
    container.scrollLeft = Math.max(0, container.scrollLeft + delta);
};

// PWA Theme-Color Sync, Service Worker Registration & Install Prompt State
(() => {
    const PWA_DISMISS_KEY = 'arsipkuliah_pwa_dismissed_until';
    let deferredInstallPrompt = null;

    const syncThemeColorMeta = (dark) => {
        const meta = document.getElementById('pwa-theme-color');
        if (meta) {
            meta.setAttribute('content', dark ? '#1c2536' : '#ffffff');
        }
    };

    window.addEventListener('arsipkuliah-theme-changed', (event) => {
        syncThemeColorMeta(Boolean(event?.detail?.dark));
    });

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        window.dispatchEvent(new CustomEvent('arsipkuliah-pwa-install-available'));
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        window.dispatchEvent(new CustomEvent('arsipkuliah-pwa-installed'));
    });

    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
                // Abaikan diam-diam bila browser menolak registrasi SW (mis. mode privat ketat)
            });
        });
    }

    const isDismissed = () => {
        try {
            const until = Number(localStorage.getItem(PWA_DISMISS_KEY) || 0);
            return until > Date.now();
        } catch {
            return false;
        }
    };

    const markDismissed = (days = 7) => {
        try {
            localStorage.setItem(PWA_DISMISS_KEY, String(Date.now() + days * 24 * 60 * 60 * 1000));
        } catch {
            // Abaikan error penyimpanan lokal
        }
    };

    const isStandaloneMode = () => {
        return window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator.standalone === true;
    };

    const isIosSafari = () => {
        const ua = window.navigator.userAgent || '';
        const isAppleTouch = /iphone|ipad|ipod/i.test(ua) && !window.MSStream;
        const isSafari = /safari/i.test(ua) && !/crios|fxios|edgios|opios/i.test(ua);
        return isAppleTouch && isSafari;
    };

    window.arsipCreatePwaInstallBanner = () => ({
        visible: false,
        mode: 'prompt',
        installing: false,

        init() {
            if (isStandaloneMode() || isDismissed()) {
                this.visible = false;
                return;
            }

            if (deferredInstallPrompt) {
                this.mode = 'prompt';
                this.visible = true;
            } else if (isIosSafari()) {
                this.mode = 'ios';
                this.visible = true;
            }

            window.addEventListener('arsipkuliah-pwa-install-available', () => {
                if (!isStandaloneMode() && !isDismissed()) {
                    this.mode = 'prompt';
                    this.visible = true;
                }
            });

            window.addEventListener('arsipkuliah-pwa-installed', () => {
                this.visible = false;
                this.installing = false;
            });
        },

        dismiss() {
            this.visible = false;
            markDismissed(7);
        },

        async install() {
            if (!deferredInstallPrompt || this.installing) {
                return;
            }

            this.installing = true;
            try {
                await deferredInstallPrompt.prompt();
                const choice = await deferredInstallPrompt.userChoice;
                if (choice?.outcome === 'accepted') {
                    this.visible = false;
                } else {
                    markDismissed(7);
                    this.visible = false;
                }
            } catch {
                this.visible = false;
            } finally {
                deferredInstallPrompt = null;
                this.installing = false;
            }
        },
    });
})();

Alpine.start();

/**
 * Progressive live search and partial filtering for GET filter forms ([data-live-search-form]),
 * category tab bars ([data-live-filter-tabs]), reset links ([data-live-filter-reset]),
 * and pagination links inside [data-live-search-results] without losing scroll position.
 */
document.addEventListener('DOMContentLoaded', () => {
    const isModifiedClick = (event) => event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0;

    document.querySelectorAll('form[data-live-search-form]').forEach((form) => {
        const resultsEl = document.querySelector('[data-live-search-results]');
        const searchInput = form.querySelector('input[type="search"]');
        const tabsEl = document.querySelector('[data-live-filter-tabs]');

        if (!resultsEl || !searchInput) {
            return;
        }

        let debounceTimer = null;
        let activeController = null;
        let lastFetchedUrl = window.location.href;

        const buildUrlFromForm = () => {
            const action = form.getAttribute('action') || window.location.pathname;
            const url = new URL(action, window.location.origin);
            const params = new URLSearchParams();
            const formData = new FormData(form);

            for (const [key, value] of formData.entries()) {
                const strVal = String(value).trim();
                if (strVal !== '' || key === 'status') {
                    params.set(key, strVal);
                }
            }

            url.search = params.toString();

            return url.toString();
        };

        const computeSecondaryFilterCount = () => {
            let count = 0;

            ['subject_id', 'semester_id', 'study_program'].forEach((name) => {
                const field = form.elements.namedItem(name);
                if (field && String(field.value || '').trim() !== '') {
                    count += 1;
                }
            });

            const sortField = form.elements.namedItem('sort');
            if (sortField && String(sortField.value || 'latest') !== 'latest') {
                count += 1;
            }

            return count;
        };

        const syncFormFromFresh = (freshForm, syncInputs) => {
            form.querySelectorAll('input[type="hidden"]').forEach((input) => input.remove());

            if (freshForm) {
                Array.from(freshForm.querySelectorAll('input[type="hidden"]'))
                    .reverse()
                    .forEach((hidden) => {
                        form.prepend(hidden.cloneNode(true));
                    });

                if (syncInputs) {
                    const freshSearch = freshForm.querySelector('input[type="search"]');
                    searchInput.value = freshSearch ? freshSearch.value : '';

                    form.querySelectorAll('select').forEach((select) => {
                        const freshSelect = freshForm.querySelector(`select[name="${select.name}"]`);
                        if (freshSelect) {
                            select.value = freshSelect.value;
                        }
                    });
                }
            }

            window.dispatchEvent(new CustomEvent('arsip-filter-count-updated', {
                detail: { count: computeSecondaryFilterCount() },
            }));
        };

        const applyLiveFilter = async (
            targetUrl,
            {
                syncInputs = false,
                historyMode = 'replace',
                force = false,
                scrollIntoViewIfAbove = false,
                fallbackNavigateOnError = false,
            } = {},
        ) => {
            if (!force && targetUrl === lastFetchedUrl) {
                return;
            }

            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            resultsEl.classList.add('opacity-60', 'transition-opacity');
            resultsEl.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                    signal: activeController.signal,
                });

                if (response.redirected && response.url.includes('/login')) {
                    window.location.href = response.url;
                    return;
                }

                if (!response.ok) {
                    if (fallbackNavigateOnError) {
                        window.location.href = targetUrl;
                    }
                    return;
                }

                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const freshResults = parsed.querySelector('[data-live-search-results]');

                if (!freshResults) {
                    if (fallbackNavigateOnError) {
                        window.location.href = targetUrl;
                    }
                    return;
                }

                resultsEl.innerHTML = freshResults.innerHTML;

                const freshTabs = parsed.querySelector('[data-live-filter-tabs]');
                if (tabsEl && freshTabs) {
                    const prevScrollLeft = tabsEl.scrollLeft;
                    tabsEl.innerHTML = freshTabs.innerHTML;
                    tabsEl.scrollLeft = prevScrollLeft;
                    window.arsipCenterActiveTab?.(tabsEl, '[data-active-category]');
                    tabsEl.dispatchEvent(new CustomEvent('arsip-tabs-updated'));
                }

                const freshForm = parsed.querySelector('form[data-live-search-form]');
                syncFormFromFresh(freshForm, syncInputs);

                lastFetchedUrl = targetUrl;

                if (historyMode === 'push') {
                    window.history.pushState({ arsipLiveFilter: true }, '', targetUrl);
                } else if (historyMode === 'replace') {
                    window.history.replaceState({ arsipLiveFilter: true }, '', targetUrl);
                }

                if (scrollIntoViewIfAbove) {
                    const anchorEl = tabsEl || resultsEl;
                    const rect = anchorEl.getBoundingClientRect();
                    if (rect.top < 76) {
                        window.scrollTo({
                            top: Math.max(0, window.scrollY + rect.top - 80),
                            behavior: 'smooth',
                        });
                    }
                }
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    console.error('Live filter error:', error);
                }
            } finally {
                resultsEl.classList.remove('opacity-60');
                resultsEl.removeAttribute('aria-busy');
            }
        };

        const scheduleSearch = () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                applyLiveFilter(buildUrlFromForm(), {
                    syncInputs: false,
                    historyMode: 'replace',
                });
            }, 180);
        };

        searchInput.addEventListener('input', scheduleSearch);
        searchInput.addEventListener('search', () => {
            clearTimeout(debounceTimer);
            applyLiveFilter(buildUrlFromForm(), {
                syncInputs: false,
                historyMode: 'replace',
            });
        });

        form.querySelectorAll('select[data-live-filter-select]').forEach((select) => {
            select.addEventListener('change', () => {
                clearTimeout(debounceTimer);
                applyLiveFilter(buildUrlFromForm(), {
                    syncInputs: false,
                    historyMode: 'push',
                    force: true,
                    fallbackNavigateOnError: true,
                });
            });
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(debounceTimer);
            applyLiveFilter(buildUrlFromForm(), {
                syncInputs: false,
                historyMode: 'replace',
                force: true,
            });
        });

        if (tabsEl) {
            tabsEl.addEventListener('click', (event) => {
                if (isModifiedClick(event)) {
                    return;
                }

                const link = event.target.closest('a[data-live-filter-link]');
                if (!link || !link.href) {
                    return;
                }

                event.preventDefault();
                clearTimeout(debounceTimer);

                const url = new URL(link.href, window.location.origin);
                const typedQuery = searchInput.value.trim();
                if (typedQuery !== '') {
                    url.searchParams.set('q', typedQuery);
                } else {
                    url.searchParams.delete('q');
                }

                applyLiveFilter(url.toString(), {
                    syncInputs: false,
                    historyMode: 'push',
                    force: true,
                    fallbackNavigateOnError: true,
                });
            });
        }

        resultsEl.addEventListener('click', (event) => {
            if (isModifiedClick(event)) {
                return;
            }

            const filterLink = event.target.closest('a[data-live-filter-reset], nav[role="navigation"] a[href]');
            if (!filterLink || !filterLink.href) {
                return;
            }

            event.preventDefault();
            clearTimeout(debounceTimer);

            const isReset = filterLink.hasAttribute('data-live-filter-reset');

            applyLiveFilter(filterLink.href, {
                syncInputs: isReset,
                historyMode: 'push',
                force: true,
                scrollIntoViewIfAbove: !isReset,
                fallbackNavigateOnError: true,
            });
        });

        window.addEventListener('popstate', () => {
            applyLiveFilter(window.location.href, {
                syncInputs: true,
                historyMode: 'none',
                force: true,
            });
        });
    });

    // Lazy-load ApexCharts only on pages with Admin Dashboard charts
    const uploadChartEl = document.querySelector('[data-admin-upload-chart]');
    const categoryChartEl = document.querySelector('[data-admin-category-chart]');

    if (uploadChartEl || categoryChartEl) {
        import('apexcharts').then(({ default: ApexCharts }) => {
            const isDarkMode = () => document.documentElement.classList.contains('dark');
            let uploadChart = null;
            let categoryChart = null;

            const uploadThemeOptions = (dark) => ({
                chart: { foreColor: dark ? '#7c8fac' : '#5a6a85' },
                colors: ['#5d87ff', '#49beff'],
                stroke: { colors: [dark ? '#1c2536' : '#ffffff'] },
                xaxis: { labels: { style: { fontSize: '11px', colors: dark ? '#7c8fac' : '#5a6a85' } } },
                yaxis: { labels: { style: { fontSize: '11px', colors: dark ? '#7c8fac' : '#5a6a85' } } },
                grid: { borderColor: dark ? '#333f55' : '#dfe5ef' },
                legend: { labels: { colors: dark ? '#cbd5e1' : '#2a3547' } },
            });

            const categoryThemeOptions = (dark, total) => ({
                stroke: { colors: [dark ? '#1c2536' : '#ffffff'] },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '74%',
                            labels: {
                                show: true,
                                name: {
                                    show: true,
                                    fontSize: '11px',
                                    color: dark ? '#7c8fac' : '#5a6a85',
                                    offsetY: -4,
                                },
                                value: {
                                    show: true,
                                    fontSize: '20px',
                                    fontWeight: 600,
                                    color: dark ? '#ffffff' : '#1c2536',
                                    offsetY: 4,
                                    formatter: (val) => `${val}`,
                                },
                                total: {
                                    show: true,
                                    label: 'Total Arsip',
                                    fontSize: '11px',
                                    color: dark ? '#7c8fac' : '#5a6a85',
                                    formatter: () => `${total}`,
                                },
                            },
                        },
                    },
                },
            });

            if (uploadChartEl) {
                const payload = JSON.parse(uploadChartEl.dataset.adminUploadChart || '{}');
                const labels = Array.isArray(payload.labels) ? payload.labels : [];
                const publicSeries = Array.isArray(payload.publicSeries) ? payload.publicSeries : [];
                const privateSeries = Array.isArray(payload.privateSeries) ? payload.privateSeries : [];
                const maxVal = Math.max(
                    4,
                    ...labels.map((_, idx) => (publicSeries[idx] || 0) + (privateSeries[idx] || 0))
                );
                const dark = isDarkMode();

                uploadChart = new ApexCharts(uploadChartEl, {
                    chart: {
                        type: 'bar',
                        height: 265,
                        stacked: true,
                        toolbar: { show: false },
                        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif',
                        foreColor: dark ? '#7c8fac' : '#5a6a85',
                    },
                    series: [
                        { name: 'Arsip Publik', data: publicSeries },
                        { name: 'Arsip Privat', data: privateSeries },
                    ],
                    colors: ['#5d87ff', '#49beff'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '34%',
                            borderRadius: 6,
                            borderRadiusApplication: 'end',
                        },
                    },
                    dataLabels: { enabled: false },
                    stroke: {
                        show: true,
                        width: 2,
                        colors: [dark ? '#1c2536' : '#ffffff'],
                    },
                    xaxis: {
                        categories: labels,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { fontSize: '11px', colors: dark ? '#7c8fac' : '#5a6a85' } },
                    },
                    yaxis: {
                        min: 0,
                        max: Math.ceil(maxVal * 1.25),
                        tickAmount: 4,
                        labels: {
                            style: { fontSize: '11px', colors: dark ? '#7c8fac' : '#5a6a85' },
                            formatter: (val) => `${Math.round(val)}`,
                        },
                    },
                    grid: {
                        borderColor: dark ? '#333f55' : '#dfe5ef',
                        strokeDashArray: 4,
                        xaxis: { lines: { show: false } },
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'right',
                        fontSize: '11px',
                        labels: { colors: dark ? '#cbd5e1' : '#2a3547' },
                        markers: { size: 7, shape: 'circle' },
                        itemMargin: { horizontal: 10 },
                    },
                    tooltip: {
                        theme: 'dark',
                        y: {
                            formatter: (val) => `${val} arsip`,
                        },
                    },
                    responsive: [
                        {
                            breakpoint: 640,
                            options: {
                                plotOptions: { bar: { columnWidth: '48%' } },
                            },
                        },
                    ],
                });

                uploadChart.render();
            }

            let categoryTotal = 0;

            if (categoryChartEl) {
                const items = JSON.parse(categoryChartEl.dataset.adminCategoryChart || '[]');
                const series = items.map((item) => Number(item.count || 0));
                const labels = items.map((item) => item.name);
                const colors = items.map((item) => item.color);
                categoryTotal = series.reduce((sum, n) => sum + n, 0);

                if (categoryTotal > 0) {
                    const dark = isDarkMode();
                    categoryChart = new ApexCharts(categoryChartEl, {
                        chart: {
                            type: 'donut',
                            height: 210,
                            fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif',
                            toolbar: { show: false },
                        },
                        series,
                        labels,
                        colors,
                        stroke: { width: 2, colors: [dark ? '#1c2536' : '#ffffff'] },
                        dataLabels: { enabled: false },
                        legend: { show: false },
                        ...categoryThemeOptions(dark, categoryTotal),
                        tooltip: {
                            theme: 'dark',
                            fillSeriesColor: false,
                            y: {
                                formatter: (val) => `${val} arsip`,
                            },
                        },
                    });

                    categoryChart.render();
                }
            }

            window.addEventListener('arsipkuliah-theme-changed', (event) => {
                const dark = Boolean(event.detail?.dark);
                if (uploadChart) {
                    uploadChart.updateOptions(uploadThemeOptions(dark), false, false);
                }
                if (categoryChart && categoryTotal > 0) {
                    categoryChart.updateOptions(categoryThemeOptions(dark, categoryTotal), false, false);
                }
            });
        });
    }
});
