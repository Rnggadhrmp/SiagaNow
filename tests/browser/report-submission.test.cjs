const assert = require('node:assert/strict');
const { test } = require('node:test');

const modulePromise = import('../../public/js/report-submission.js');

const committed = {
    submission_outcome: 'committed',
    idempotency_replayed: false,
    data: { id: 81, status: 'submitted', ai_analysis: { status: 'pending', preparation_status: 'dispatch_unknown' } },
};

test('confirmed web receipt keeps report persistence separate from AI readiness', async () => {
    const { classifyReportReply } = await modulePromise;
    const first = classifyReportReply(201, committed);
    assert.equal(first.state, 'confirmed');
    assert.match(first.text, /Nomor laporan: #81/);
    assert.match(first.text, /Kesiapan analisis AI belum dapat dipastikan/);
    const replay = classifyReportReply(200, {
        ...committed, idempotency_replayed: true, data: { id: 81, status: 'verified' },
    });
    assert.equal(replay.state, 'confirmed');
    assert.match(replay.text, /Laporan sebelumnya sudah tersimpan/);
    assert.match(replay.text, /Terverifikasi/);
});

test('malformed or contradictory 2xx receipts remain uncertain', async () => {
    const { classifyReportReply } = await modulePromise;
    for (const [status, body] of [
        [201, null],
        [201, { ...committed, data: { id: 81 } }],
        [201, { ...committed, data: { id: -1, status: 'submitted' } }],
        [201, { ...committed, data: { id: 81, status: 'toString' } }],
        [201, { ...committed, idempotency_replayed: true }],
        [201, { ...committed, submission_outcome: 'unconfirmed' }],
        [200, committed],
        [204, committed],
    ]) {
        const result = classifyReportReply(status, body);
        assert.equal(result.state, 'uncertain');
        assert.match(result.text, /Periksa riwayat/);
        assert.doesNotMatch(result.text, /berhasil disimpan/);
    }
});

test('conflict, deleted report, validation, unconfirmed and session have distinct states', async () => {
    const { classifyReportReply } = await modulePromise;
    assert.equal(classifyReportReply(409, { code: 'idempotency_conflict' }).state, 'conflict');
    assert.equal(classifyReportReply(410, { code: 'idempotency_report_gone' }).state, 'gone');
    assert.deepEqual(classifyReportReply(422, { errors: { title: ['Judul wajib diisi.'] } }),
        { state: 'validation', text: 'Judul wajib diisi.' });
    assert.equal(classifyReportReply(503, { submission_outcome: 'unconfirmed' }).state, 'uncertain');
    for (const status of [401, 403, 419]) {
        assert.equal(classifyReportReply(status, null).state, 'session');
    }
    assert.equal(classifyReportReply(409, { code: 'report_account_changed' }).state, 'session');
});
