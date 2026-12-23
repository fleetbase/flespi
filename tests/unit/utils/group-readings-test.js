import groupReadings from 'dummy/utils/group-readings';
import { module, test } from 'qunit';

module('Unit | Utility | group-readings', function () {
    test('it groups readings by the first part of their names', function (assert) {
        const groups = groupReadings({ 'position.speed': 42, 'position.latitude': 1.5, 'can.engine.rpm': 900, ident: 'abc', 'engine.ignition.status': true, extra: { nested: 1 } });

        assert.deepEqual(
            groups.map(({ name }) => name),
            ['can', 'engine', 'message', 'position']
        );
        assert.deepEqual(groups.find(({ name }) => name === 'can').readings, [{ key: 'can.engine.rpm', name: 'engine.rpm', value: 900 }], 'keeps the rest of a longer name');
        assert.strictEqual(groups.find(({ name }) => name === 'engine').readings[0].value, 'true', 'shows switches as text');
        assert.deepEqual(groups.find(({ name }) => name === 'message').readings, [{ key: 'ident', name: 'ident', value: 'abc' }], 'leaves out nested values');
    });

    test('it takes nothing', function (assert) {
        assert.deepEqual(groupReadings(), []);
        assert.deepEqual(groupReadings(null), []);
    });
});
