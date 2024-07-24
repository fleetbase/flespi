import Component from '@glimmer/component';
import { inject as service } from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

export default class FlespiDeviceSelectComponent extends Component {
    @service universe;
    @service fetch;
    @service notifications;
    @tracked devices = [];
    @tracked selected;

    get flespi() {
        return this.universe.getServiceFromEngine('@fleetbase/flespi-engine', 'flespi', { inject: { fetch: this.fetch } });
    }

    constructor(owner, { value }) {
        super(...arguments);
        this.selected = value;
        this.getDevices.perform();
    }

    @task *getDevices() {
        try {
            this.devices = yield this.flespi.getAllDevices();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @action updateValue(el, [value]) {
        this.selected = this.findDevice(value);
    }

    @action selectDevice(device) {
        this.selected = device;

        if (typeof this.args.onDeviceSelected === 'function') {
            this.args.onDeviceSelected(device);
        }
    }

    findDevice(deviceId) {
        return this.devices.find(({ id }) => {
            if (typeof deviceId === 'string' || typeof deviceId === 'number') {
                return id === deviceId;
            }

            return deviceId.id === id;
        });
    }
}
