import setupFlespiDevice from 'dummy/utils/setup-flespi-device';
import { module, test } from 'qunit';

module('Unit | Utility | setupFlespiDevice', function () {
    test('it works', function (assert) {
        let result = setupFlespiDevice();
        assert.ok(result);
    });
});
