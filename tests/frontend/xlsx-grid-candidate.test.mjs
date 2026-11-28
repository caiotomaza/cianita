import test from 'node:test';
import assert from 'node:assert/strict';
import { columnLabel, storedCell } from '../../resources/js/experimental/xlsx-grid-candidate.ts';

const cell = (kind, value, cached = false) => ({ row: 1, col: 1, kind, value, cached });
test('stored values remain literal, never computed or interpreted as HTML', () => {
    for (const value of ['=1+1', '<img src=x onerror=alert(1)>', '12345678901234567890']) {
        assert.equal(storedCell(cell('text', value)), value);
    }
    assert.equal(storedCell(cell('number', '99', true)), '99');
});
test('missing cache differs from empty stored string and blank', () => {
    assert.equal(storedCell(cell('missing_cache', null)), 'Resultado não armazenado');
    assert.equal(storedCell(cell('text', '', true)), '');
    assert.equal(storedCell(cell('blank', null)), '');
    assert.equal(storedCell(), '');
});
test('booleans, dates and stored errors have explicit display', () => {
    assert.equal(storedCell(cell('boolean', '1')), 'VERDADEIRO');
    assert.equal(storedCell(cell('boolean', '0')), 'FALSO');
    assert.equal(storedCell(cell('date', '2024-02-29')), '2024-02-29');
    assert.equal(storedCell(cell('date_serial_1900', '60')), '60 (serial 1900)');
    assert.equal(storedCell(cell('date_serial_1904', '0')), '0 (serial 1904)');
    assert.equal(storedCell(cell('error', '#REF!')), '#REF!');
});
test('column labels cover boundary and reject invalid indices', () => {
    assert.deepEqual([1, 26, 27, 52, 128].map(columnLabel), ['A', 'Z', 'AA', 'AZ', 'DX']);
    for (const value of [0, 129, 1.5, NaN, Infinity]) assert.equal(columnLabel(value), '');
});
