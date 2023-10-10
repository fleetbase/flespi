import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, get } from '@ember/object';
import getFlespiDeviceFields from '../utils/get-flespi-device-fields';

export default class FlespiDeviceManagementComponent extends Component {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @tracked devices = [];
    @tracked selectedColumn = [];
    @tracked selectedCommand;
    @tracked commands;
    @tracked commandProperties;
    @tracked deviceLocations = [
        {
            name: 'Left Front Door',
            slug: 'left_front_door',
            description: "The front door on the driver's side.",
        },
        {
            name: 'Left Back Door',
            slug: 'left_back_door',
            description: "The back door on the driver's side.",
        },
        {
            name: 'Right Front Door',
            slug: 'right_front_door',
            description: "The front door on the passenger's side.",
        },
        {
            name: 'Right Back Door',
            slug: 'right_back_door',
            description: "The back door on the passenger's side.",
        },
        {
            name: 'Left Front Wheel',
            slug: 'left_front_wheel',
            description: "The front wheel on the driver's side.",
        },
        {
            name: 'Left Back Wheel',
            slug: 'left_back_wheel',
            description: "The back wheel on the driver's side.",
        },
        {
            name: 'Right Front Wheel',
            slug: 'right_front_wheel',
            description: "The front wheel on the passenger's side.",
        },
        {
            name: 'Right Back Wheel',
            slug: 'right_back_wheel',
            description: "The back wheel on the passenger's side.",
        },
        {
            name: 'Trunk',
            slug: 'trunk',
            description: 'The storage compartment at the back of the vehicle.',
        },
        {
            name: 'Hood',
            slug: 'hood',
            description: 'The covering of the engine compartment.',
        },
        {
            name: 'Dashboard',
            slug: 'dashboard',
            description: "The front panel in the driver's area.",
        },
        {
            name: 'Ignition',
            slug: 'ignition',
            description: "The system that starts the vehicle's engine.",
        },
        {
            name: 'Roof',
            slug: 'roof',
            description: 'The top covering of the vehicle.',
        },
        {
            name: 'Center Console',
            slug: 'center_console',
            description: 'The control panel and storage between the front seats.',
        },
        {
            name: 'Undercarriage',
            slug: 'undercarriage',
            description: 'The underside of the vehicle.',
        },
        {
            name: 'Engine Compartment',
            slug: 'engine_compartment',
            description: "The compartment housing the vehicle's engine.",
        },
        {
            name: 'Rearview Mirror',
            slug: 'rearview_mirror',
            description: 'The mirror providing a view to the rear.',
        },
        {
            name: 'Glove Box',
            slug: 'glove_box',
            description: 'The storage compartment in front of the passenger seat.',
        },
        {
            name: 'Front Bumper',
            slug: 'front_bumper',
            description: 'The protective bar at the front of the vehicle.',
        },
        {
            name: 'Rear Bumper',
            slug: 'rear_bumper',
            description: 'The protective bar at the back of the vehicle.',
        },
        {
            name: 'Sun Visor',
            slug: 'sun_visor',
            description: 'The flap above the driver or passenger used to block the sun.',
        },
        {
            name: 'A-Pillar',
            slug: 'a_pillar',
            description: 'The vertical support on either side of the windshield.',
        },
        {
            name: 'B-Pillar',
            slug: 'b_pillar',
            description: 'The vertical support at the rear of the front door windows.',
        },
        {
            name: 'C-Pillar',
            slug: 'c_pillar',
            description: 'The vertical support at the rear of the rear door windows.',
        },
    ];

    constructor() {
        super(...arguments);
        this.loadDevicesForVehicle();
    }

    @action loadDevicesForVehicle() {
        this.store.query('vehicle-device', { vehicle_uuid: this.args.vehicle.id }).then((devices) => {
            this.devices = devices.toArray().map(function (device) {
                device.fields = getFlespiDeviceFields(device.device_type);
                device.has_fields = Object.keys(device.fields).length > 0;
                return device;
            });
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
            confirm: (modal, done) => {
                modal.startLoading();

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`New device (${device.device_name} [${device.device_id}]) added to vehicle.`);
                        this.devices.pushObject(device);
                        return this.hostRouter.refresh().finally(() => {
                            done();
                        });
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
            confirm: (modal, done) => {
                modal.startLoading();

                device
                    .destroyRecord()
                    .then(() => {
                        this.notifications.success(`Device (${device.device_name}) has been deleted.`);
                        this.devices.removeObject(device);
                        return this.hostRouter.refresh().finally(() => {
                            done();
                        });
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                        modal.stopLoading();
                    });
            },
        });
    }

    @action sendCommand(device) {
        this.modalsManager.show('modals/send-command-form', {
            title: 'Send Command',
            acceptButtonText: 'Send',
            acceptButtonIcon: 'save',
            modalClass: 'modal-sm',
            device,
            onCommandSelected: (command) => {
                this.selectedCommand = command;
                this.commandProperties = {};
            },
            onCommandProperties: (properties) => {
                this.commandProperties = properties;
            },
            confirm: async (modal, done) => {
                modal.startLoading();
                const data = {
                    device_id: device.device_id,
                    command_name: this.selectedCommand.name,
                    command_properties: this.commandProperties,
                };

                const results = await this.fetch
                    .post('devices/send-command', data, {
                        namespace: 'flespi/int/v1',
                    })
                    .catch((error) => {
                        modal.stopLoading();
                        this.notifications.serverError(error, 'Unable to send the command.');
                    });

                modal.done().then(() => {
                    if (results?.result?.length > 0) {
                        this.notifications.success(`Send command (${this.selectedCommand.label || 'Untitled'}) success.`);
                        return this.hostRouter.refresh();
                    } else {
                        modal.stopLoading();
                        this.notifications.serverError(results?.errors[0]?.reason, 'Unable to send the command.');
                    }
                });
            },
        });
    }

    @action assignCommands(device) {
        this.selectedColumn = device.meta.find((item) => item.hasOwnProperty('device_command'))?.device_command ?? [];
        this.commands = device.meta.find((item) => item.hasOwnProperty('commands'))?.commands ?? [];

        this.modalsManager.show('modals/assign-commands-form', {
            title: 'Assign Commands',
            acceptButtonText: 'Save Changes',
            acceptButtonIcon: 'save',
            modalClass: 'modal-sm',
            device,
            selectCommands: (column) => {
                if (!device.meta) {
                    device.meta = {};
                }
                if (column.value === true) {
                    this.selectedColumn.pushObject(column);
                } else {
                    this.selectedColumn = this.selectedColumn.filter((col) => col.name !== column.name);
                }
            },
            setCommands: (commands) => {
                this.commands = commands;
            },
            confirm: (modal, done) => {
                modal.startLoading();

                device.set('meta', [{ device_command: this.selectedColumn }, { commands: this.commands }]);

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`Assign Commands (${device.device_name} [${device.device_id}]) added to vehicle devices.`);
                        return this.hostRouter.refresh().finally(() => {
                            done();
                        });
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }
}
