'use strict';

/**
 * Pins the behavior of admin/js/acf-spotlight.js: the Location to Feature dropdown asks for the
 * locations of the provider picked in the form, and a new provider clears the picked location.
 *
 * The script is loaded unchanged into a jsdom window that carries a stub of ACF's `acf` global.
 *
 * Run: npm test
 */

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const { JSDOM } = require('jsdom');

const source = fs.readFileSync(path.resolve(__dirname, '..', '..', 'admin', 'js', 'acf-spotlight.js'), 'utf8');
const PROVIDER = 'field_clinical_resource_spotlight_provider';
const LOCATION = 'field_clinical_resource_spotlight_location';

/**
 * Runs the script against a form with the given fields, keyed by ACF field key.
 */
function load(fields) {
    const { window } = new JSDOM('<!doctype html><body></body>', { runScripts: 'outside-only' });
    const hooks = {};

    window.acf = {
        addFilter: (name, callback) => (hooks[name] = callback),
        addAction: (name, callback) => (hooks[name] = callback),
        getField: (key) => fields[key] || null,
    };
    window.eval(source);

    return hooks;
}

/**
 * A stand-in for an ACF select field.
 */
function selectField(value) {
    const field = {
        value,
        changes: 0,
        val: () => field.value,
        on: (event, callback) => (field[event] = callback),
        $input: () => ({
            val(next) {
                field.value = next;

                return { trigger: (event) => (field.changes += event === 'change' ? 1 : 0) };
            },
        }),
    };

    return field;
}

test('the script does nothing without ACF', () => {
    const { window } = new JSDOM('', { runScripts: 'outside-only' });

    assert.doesNotThrow(() => window.eval(source));
});

test('the location request carries the provider picked in the form', () => {
    const filter = (fields) => load(fields).select2_ajax_data({ field_key: LOCATION }).uamswp_spotlight_provider;

    assert.equal(filter({ [PROVIDER]: selectField('7') }), '7');
    assert.equal(filter({ [PROVIDER]: selectField('') }), 0);
    assert.equal(filter({}), 0);
});

test('a request for another field is left alone', () => {
    const data = { field_key: PROVIDER, s: 'a' };

    assert.deepEqual(load({ [PROVIDER]: selectField('7') }).select2_ajax_data(data), { field_key: PROVIDER, s: 'a' });
});

test('a new provider clears the location, and a change to the same provider keeps it', () => {
    const provider = selectField('7');
    const location = selectField('20');
    load({ [PROVIDER]: provider, [LOCATION]: location })[`new_field/key=${PROVIDER}`](provider);

    provider.change();
    assert.deepEqual([location.value, location.changes], ['20', 0]);

    provider.value = '8';
    provider.change();
    assert.deepEqual([location.value, location.changes], [null, 1]);
});

test('a new provider with no location field on the page is not an error', () => {
    const provider = selectField('7');
    load({ [PROVIDER]: provider })[`new_field/key=${PROVIDER}`](provider);
    provider.value = '8';

    assert.doesNotThrow(() => provider.change());
});
