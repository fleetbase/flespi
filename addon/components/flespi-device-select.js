import Component from '@glimmer/component';
import { inject as service } from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';
import { guidFor } from '@ember/object/internals';

export default class FespiDeviceSelectComponent extends Component {
    @service universe;
    @service fetch;
    @tracked devices = [];
    @tracked selected;
    @tracked isLoading = true;
    @tracked value;
    @tracked id = guidFor(this);

    constructor() {
        super(...arguments);
        this.injectFlespiService();
        this.setupComponent();
    }

    injectFlespiService() {
        this.flespi = this.universe.getServiceFromEngine('@fleetbase/flespi-engine', 'flespi');
    }

    @action async setupComponent() {
        this.devices = await this.flespi.getAllDevices();

        if (this.args.value) {
            this.selected = this.findDevice(this.args.value);
        }

        this.isLoading = false;
    }

    @action changed(value) {
        const device = this.findDevice(value);

        if (device) {
            this.selectDevice(device);
        }
    }

    @action listenForInputChanges(element) {
        setInterval(() => {
            const { value } = element;

            if (this.value !== value) {
                this.value = value;
                this.changed(value);
            }
        }, 100);
    }

    @action selectDevice(device) {
        this.selected = device;

        if (typeof this.args.onDeviceSelected === 'function') {
            this.args.onDeviceSelected(device);
        }
    }

    @action findDevice(deviceId) {
        return this.devices.find(({ id }) => {
            if (typeof deviceId === 'string' || typeof deviceId === 'number') {
                return id === deviceId;
            }
            
            return deviceId.id === id;
        });
    }
}
