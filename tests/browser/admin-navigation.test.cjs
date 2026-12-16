const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { runInNewContext } = require('node:vm');
const test = require('node:test');

const layout = readFileSync(process.env.SIAGANOW_ADMIN_LAYOUT ?? 'resources/views/admin/layout.blade.php', 'utf8');

test('mobile admin navigation transfers and restores keyboard focus', () => {
    const script = [...layout.matchAll(/<script>([\s\S]*?)<\/script>/g)].at(-1)[1];
    const listeners = {};
    let active;
    const element = (name) => {
        const classes = new Set();
        return {
            events: {}, attributes: {},
            addEventListener(event, listener) { this.events[event] = listener; },
            setAttribute(name, value) { this.attributes[name] = value; },
            focus() { active = name; },
            classList: {
                toggle(value, force = !classes.has(value)) {
                    if (force) classes.add(value);
                    else classes.delete(value);
                    return force;
                },
                remove(value) { classes.delete(value); },
                contains(value) { return classes.has(value); },
            },
        };
    };
    const sidebar = element('sidebar');
    const menu = element('menu');
    const link = element('link');
    const scrim = element('scrim');
    sidebar.querySelector = () => link;
    sidebar.contains = (node) => node === sidebar || node === link;
    runInNewContext(script, {
        window: { matchMedia: () => ({ matches: true, addEventListener() {} }) },
        document: {
            getElementById: (id) => ({ adminSidebar: sidebar, adminMenu: menu, adminScrim: scrim })[id],
            addEventListener: (event, listener) => { listeners[event] = listener; },
        },
    });

    menu.events.click();
    assert.equal(menu.attributes['aria-expanded'], 'true');
    assert.equal(active, 'link');
    listeners.keydown({ key: 'Escape' });
    assert.equal(menu.attributes['aria-expanded'], 'false');
    assert.equal(active, 'menu');
    menu.events.click();
    listeners.focusin({ target: {} });
    assert.equal(menu.attributes['aria-expanded'], 'false');
    assert.match(layout, /visibility:hidden;transform:translateX\(-100%\)/);
});
