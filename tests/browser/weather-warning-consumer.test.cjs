const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { runInNewContext } = require('node:vm');
const test = require('node:test');

function element() {
    return {
        children: [], dataset: {}, textContent: '',
        appendChild(child) { this.children.push(child); },
        replaceChildren() { this.children = []; },
    };
}

function fixture() {
    const blade = readFileSync(process.env.SIAGANOW_WARNING_VIEW ?? 'resources/views/risk-check.blade.php', 'utf8');
    const script = blade.slice(blade.indexOf('    function clearWarningResults'), blade.indexOf('    async function checkWeatherWarnings'));
    const warningHeadingStatus = element();
    const warningResults = element();
    const warningPanel = element();
    const render = runInNewContext(script + '\nrenderWeatherWarnings;', {
        document: { createElement: element }, warningHeadingStatus, warningResults, warningPanel,
    });
    const text = node => [node.textContent, ...node.children.map(text)].join(' ');
    return { render, snapshot: () => ({
        heading: warningHeadingStatus.textContent,
        details: text(warningResults),
        status: warningPanel.dataset.warningState,
    }) };
}

test('partial coverage keeps warnings, source and timestamps visible', () => {
    const view = fixture();
    view.render({ status: 'warning_found', completeness: 'partial', source: 'BMKG',
        fetched_at: '2026-12-10T10:00:00Z', checked_at: '2026-12-10T10:01:00Z',
        warnings: [{ title: 'Hujan lebat sintetis' }] });
    const state = view.snapshot();
    assert.equal(state.status, 'warning_found');
    assert.match(state.details, /Hujan lebat sintetis/);
    assert.match(state.details, /Cakupan peringatan sebagian/);
    assert.match(state.details, /Sumber: BMKG.*10:00:00Z.*10:01:00Z/);
});

test('only complete coverage can display a negative result', () => {
    const view = fixture();
    for (const completeness of ['partial', 'unavailable', ['complete'], null]) {
        view.render({ status: 'no_warning_found', completeness, message: 'Tidak ditemukan peringatan.' });
        assert.equal(view.snapshot().status, 'unknown');
        assert.doesNotMatch(view.snapshot().heading, /Tidak ditemukan/);
    }
    view.render({ status: 'no_warning_found', completeness: 'complete' });
    assert.equal(view.snapshot().status, 'no_warning_found');
    assert.match(view.snapshot().details, /Cakupan peringatan lengkap/);
    view.render({ status: 'unknown', completeness: 'unavailable' }, false);
    assert.match(view.snapshot().details, /Cakupan peringatan tidak tersedia/);
});
