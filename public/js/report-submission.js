const uuidV4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;
const validKey = key => key.length === 36 && uuidV4.test(key);
const reportStatuses = {
    submitted: 'Menunggu pemeriksaan',
    under_review: 'Dalam peninjauan',
    verified: 'Terverifikasi',
    rejected: 'Ditolak pada peninjauan',
    closed: 'Ditutup',
};
const uncertain = 'Penyimpanan laporan belum dapat dikonfirmasi. Periksa riwayat sebelum mencoba lagi dengan kunci yang sama.';

function createKey() {
    if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

export function classifyReportReply(status, payload) {
    if (status === 201 || status === 200) {
        const report = payload?.data;
        if (payload?.submission_outcome !== 'committed' ||
            payload?.idempotency_replayed !== (status === 200) ||
            !Number.isSafeInteger(report?.id) || report.id < 1 ||
            typeof report.status !== 'string' || !Object.hasOwn(reportStatuses, report.status)) {
            return { state: 'uncertain', text: uncertain };
        }
        const analysis = report.ai_analysis;
        let aiNote = 'Status analisis AI belum tersedia.';
        if (analysis?.status === 'completed') aiNote = 'Analisis AI selesai.';
        if (analysis?.status === 'processing') aiNote = 'Analisis AI sedang berjalan.';
        if (analysis?.status === 'failed') aiNote = 'Analisis AI belum berhasil.';
        if (analysis?.status === 'pending') {
            aiNote = ['dispatch_unknown', 'dispatch_rejected', 'configuration_unavailable',
                'not_configured', 'status_update_failed'].includes(analysis.preparation_status)
                ? 'Kesiapan analisis AI belum dapat dipastikan.'
                : 'Analisis AI masih menunggu.';
        }
        const saved = status === 200 ? 'Laporan sebelumnya sudah tersimpan.' : 'Laporan berhasil disimpan.';
        return {
            state: 'confirmed',
            text: saved + ' Nomor laporan: #' + report.id + '. Status: ' + reportStatuses[report.status] + '. ' + aiNote,
        };
    }
    if (status === 409 && payload?.code === 'idempotency_conflict') {
        return { state: 'conflict', text: 'Isi laporan berbeda dari pengiriman sebelumnya. Periksa riwayat, kembalikan isian dan lampiran semula untuk mencoba lagi, atau pilih Mulai laporan baru.' };
    }
    if (status === 410 && payload?.code === 'idempotency_report_gone') {
        return { state: 'gone', text: 'Laporan dari pengiriman ini sudah tidak tersedia. Periksa riwayat sebelum mulai laporan baru.' };
    }
    if ([401, 403, 419].includes(status) || (status === 409 && payload?.code === 'report_account_changed')) {
        return { state: 'session', text: 'Sesi atau akun telah berubah. Muat ulang halaman dan periksa riwayat akun sebelum melanjutkan.' };
    }
    if (status === 422) {
        const errors = Object.values(payload?.errors ?? {}).flat().filter(message => typeof message === 'string');
        return { state: 'validation', text: errors.join(' ') || 'Periksa kembali isian dan lampiran sebelum mencoba lagi.' };
    }
    return { state: 'uncertain', text: uncertain };
}

export function bindReportSubmission(form, { timeoutMs = 30000 } = {}) {
    const account = form.elements.namedItem('_report_account').value;
    const csrf = form.elements.namedItem('_token').value;
    const storageName = 'siaganow.report.pending.' + account;
    const message = document.getElementById('form-message');
    const history = document.getElementById('report-recovery-history');
    const submit = document.getElementById('submit-report');
    const reset = document.getElementById('cancel-report');
    let key = null;
    let busy = false;
    let storageReady = false;
    let blocked = false;
    let terminal = null;

    let invalidField;
    function clearInvalidField() {
        if (!invalidField) return;
        invalidField.removeAttribute('aria-invalid');
        invalidField.removeAttribute('aria-errormessage');
        invalidField = null;
    }

    function validationTarget(key) {
        const field = key?.split('.')[0];
        if (field === 'latitude' || field === 'longitude') return document.getElementById('report-map');
        if (field === 'event_type') return form.querySelector('#event-type-options button[aria-pressed=true]');
        if (field === 'damage_level') return form.querySelector('#damage-options button[aria-pressed=true]');
        return Array.from(form.elements).find(el => el.type !== 'hidden' &&
            el.name && el.name === (field === 'evidence' ? 'evidence[]' : field));
    }

    function notice(text, kind, showHistory = false, field = null) {
        clearInvalidField();
        message.textContent = text;
        message.dataset.feedback = kind;
        if (kind === 'success') {
            const check = document.getElementById('report-confirmation-icon');
            if (check) message.prepend(check.content.cloneNode(true));
        }
        message.classList.remove('hidden', 'border-red-200', 'bg-red-50', 'text-red-800',
            'border-emerald-200', 'bg-emerald-50', 'text-emerald-900', 'border-amber-200', 'bg-amber-50', 'text-amber-900');
        message.classList.add(...(kind === 'error'
            ? ['border-red-200', 'bg-red-50', 'text-red-800']
            : kind === 'success'
                ? ['border-emerald-200', 'bg-emerald-50', 'text-emerald-900']
                : ['border-amber-200', 'bg-amber-50', 'text-amber-900']));
        history.hidden = !showHistory;
        if (kind === 'error') window.snMotion?.play(message, [{ opacity: .72 }, { opacity: 1 }]);
        if (field) {
            invalidField = field;
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-errormessage', message.id);
            field.focus({ preventScroll: true });
            field.scrollIntoView({ block: 'center', behavior: 'instant' });
        } else {
            message.scrollIntoView({ block: 'nearest' });
        }
    }

    function updateControls() {
        submit.setAttribute('aria-busy', String(busy));
        submit.disabled = busy || blocked || terminal !== null || !storageReady || (key !== null && !validKey(key));
        submit.textContent = busy ? 'Mengirim…'
            : terminal === 'confirmed' ? 'Laporan tersimpan'
            : terminal === 'gone' ? 'Laporan tidak tersedia'
            : key === null ? 'Kirim Laporan' : 'Coba Pengiriman Ini';
        if (reset) {
            reset.disabled = busy || blocked || !storageReady;
            reset.textContent = key === null ? 'Batal' : 'Mulai laporan baru';
        }
    }

    function storageError() {
        storageReady = false;
        notice('Kunci pengiriman tidak dapat diakses di tab ini. Periksa riwayat sebelum melanjutkan.', 'error', true);
        updateControls();
    }

    function unchangedDocument() {
        try {
            if (sessionStorage.getItem(storageName) === key) return true;
            blocked = true;
            notice('Upaya pengiriman di tab ini telah berubah. Muat ulang halaman dan periksa riwayat.', 'error', true);
            updateControls();
        } catch {
            storageError();
        }
        return false;
    }

    try {
        key = sessionStorage.getItem(storageName);
        storageReady = true;
        if (key !== null) {
            notice(validKey(key)
                ? 'Ada upaya pengiriman sebelumnya di tab ini. Periksa riwayat. Jika mencoba lagi, pilih isian dan lampiran semula.'
                : 'Kunci pengiriman di tab ini tidak valid. Periksa riwayat sebelum mulai laporan baru.',
            'info', true);
        }
    } catch {
        storageError();
    }
    updateControls();

    window.addEventListener('pageshow', event => {
        if (event.persisted && storageReady) unchangedDocument();
    });

    form.addEventListener('reset', event => {
        if (busy || blocked || !storageReady || !unchangedDocument()) {
            event.preventDefault();
            return;
        }
        if (key !== null) {
            if (!window.confirm('Mulai laporan baru dan hapus isian ini? Periksa riwayat jika hasil pengiriman sebelumnya belum pasti.')) {
                event.preventDefault();
                return;
            }
            try {
                sessionStorage.removeItem(storageName);
            } catch {
                event.preventDefault();
                storageError();
                return;
            }
        }
        key = null;
        terminal = null;
        clearInvalidField();
        message.classList.add('hidden');
        history.hidden = true;
        updateControls();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled || !unchangedDocument()) return;
        clearInvalidField();
        if (!form.reportValidity()) {
            notice('Periksa kembali kolom wajib yang belum diisi.', 'error', false, form.querySelector(':invalid'));
            return;
        }
        if (!form.elements.namedItem('latitude').value || !form.elements.namedItem('longitude').value) {
            notice('Pilih titik lokasi kejadian pada peta atau gunakan tombol Lokasi Saya sebelum melanjutkan.', 'error', false, validationTarget('latitude'));
            return;
        }
        const invalidCounts = ['injured', 'deceased'].some(name => {
            const value = form.elements.namedItem(name).value;
            return value !== '' && (!Number.isInteger(Number(value)) || Number(value) < 0);
        });
        if (invalidCounts) {
            notice('Jumlah korban harus berupa bilangan bulat nol atau lebih.', 'error');
            return;
        }

        const body = new FormData(form);
        if (key === null) {
            try {
                const next = createKey();
                sessionStorage.setItem(storageName, next);
                key = next;
            } catch {
                storageError();
                return;
            }
        }
        busy = true;
        updateControls();
        notice('Mengirim laporan dan lampiran secara aman…', 'info');
        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), timeoutMs);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Idempotency-Key': key,
                },
                body,
                signal: controller.signal,
            });
            const payload = await response.json().catch(() => null);
            const outcome = classifyReportReply(response.status, payload);
            if (outcome.state === 'confirmed' || outcome.state === 'gone') terminal = outcome.state;
            if (outcome.state === 'session') blocked = true;
            const validation = outcome.state === 'validation';
            const field = validation ? Object.keys(payload?.errors ?? {}).map(validationTarget).find(Boolean) : null;
            notice(outcome.text, outcome.state === 'confirmed' ? 'success' : 'error', !validation, field);
        } catch {
            notice(uncertain, 'error', true);
        } finally {
            window.clearTimeout(timer);
            busy = false;
            updateControls();
        }
    });
}

const reportForm = globalThis.document?.getElementById('report-form');
if (reportForm) bindReportSubmission(reportForm);
