import Component from '@glimmer/component';
import { inject as service } from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';
import engineService from '@fleetbase/ember-core/decorators/engine-service';

export default class FlespiDeviceSelectComponent extends Component {
    @engineService('@fleetbase/flespi-engine') flespi;
    @service universe;
    @service fetch;
    @service notifications;
    @service hostRouter;
    @service modalsManager;
    @service store;
    @tracked devices = [];
    @tracked selected;

    constructor(owner, { value }) {
        super(...arguments);
        this.selected = value && typeof value === 'object' ? value : null;
        this.getDevices.perform();
    }

    @task *getDevices() {
        try {
            this.devices = (yield this.flespi.getAllDevices()) ?? [];
            this.selected = this.findDevice(this.args.value) ?? this.selected;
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

    findDevice(device) {
        const deviceId = device && typeof device === 'object' ? device.id : device;
        if (deviceId === null || deviceId === undefined || deviceId === '') {
            return null;
        }

        return (this.devices ?? []).find(({ id }) => String(id) === String(deviceId)) ?? null;
    }
}
