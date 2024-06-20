import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, get } from '@ember/object';
import injectEngineService from '@fleetbase/ember-core/utils/inject-engine-service';
import getDeviceLocations from '../utils/get-device-locations';
import setupFlespiDevice from '../utils/setup-flespi-device';

export default class FlespiDeviceManagementComponent extends Component {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service flespi;
    @service universe;
    @tracked devices = [];
    @tracked deviceLocations = getDeviceLocations();

    constructor() {
        super(...arguments);
        // there is a bug in this utility which breaks service injection
        // temporary hack fix it to override services from this component
        injectEngineService(this, '@fleetbase/flespi-engine', 'flespi');
        this.injectServicesToFlespiService();
        this.loadDevicesForVehicle();
    }

    injectServicesToFlespiService() {
        if (this.flespi) {
            this.flespi.store = this.store;
            this.flespi.fetch = this.fetch;
            this.flespi.hostRouter = this.hostRouter;
            this.flespi.modalsManager = this.modalsManager;
            this.flespi.notifications = this.notifications;
            this.flespi.universe = this.universe;
        }
    }

    loadDevicesForVehicle() {
        const { vehicle } = this.args;

        this.flespi.loadDevicesForVehicle(vehicle.id).then((devices) => {
            this.devices = devices;
        });
    }

    @action createDevice() {
        const device = this.store.createRecord('vehicle-device', {
            vehicle_uuid: this.args.vehicle.id,
            device_provider: 'flespi',
        });

        this.modalsManager.show('modals/flespi-device-form', {
            title: 'Add Device',
            acceptButtonText: 'Save Changes',
            acceptButtonIcon: 'save',
            modalClass: 'modal-sm',
            deviceLocations: this.deviceLocations,
            device,
            selectedDeviceLocation: this.deviceLocations.objectAt(0),
            onSelectDeviceLocation: (deviceLocation) => {
                this.modalsManager.setOption('selectedDeviceLocation', deviceLocation);
                device.set('device_location', deviceLocation.slug);
            },
            onDeviceSelected: (flespiDevice) => {
                device.setProperties({
                    device_name: get(flespiDevice, 'name'),
                    device_id: get(flespiDevice, 'id'),
                    serial_number: get(flespiDevice, 'configuration.ident'),
                    device_type: get(flespiDevice, 'device_type_id'),
                });
            },
            deviceLocationSelect: this.deviceLocationSelect,
            confirm: (modal) => {
                modal.startLoading();

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`New device (${device.device_name} [${device.device_id}]) added to vehicle.`);
                        this.devices.pushObject(setupFlespiDevice(device));
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    @action deleteDevice(device) {
        this.modalsManager.confirm({
            title: `Delete Device (${device.device_name})`,
            body: 'Are you sure you want to delete this device? All of your data associated with this device will become inaccessible. This action cannot be undone.',
            confirm: (modal) => {
                modal.startLoading();

                return device
                    .destroyRecord()
                    .then(() => {
                        this.notifications.success(`Device ${device.device_name} deleted.`);
                        this.devices.removeObject(device);
                        this.loadDevicesForVehicle();
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }
}
