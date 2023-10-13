import Service from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import getFlespiDeviceFields from '../utils/get-flespi-device-fields';

export default class FlespiService extends Service {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @tracked selectedColumn = [];
    @tracked selectedCommand;
    @tracked commands;
    @tracked commandProperties;

    @action async loadDevicesForVehicle(vehicleUuid) {
        let responseDevices = [];

        await this.store.query('vehicle-device', { vehicle_uuid: vehicleUuid }).then((devices) => {
            responseDevices = devices.toArray().map(function (device) {
                device.fields = getFlespiDeviceFields(device.device_type);
                device.has_fields = Object.keys(device.fields).length > 0;
                return device;
            });
        });

        return responseDevices;
    }

    @action sendCommand(device, options = {}) {
        // hotfix set default command
        if (options.command) {
            this.selectedCommand = options.command;
        }

        console.log('default selectedCommand', this.selectedCommand);

        this.modalsManager.show('modals/send-command-form', {
            title: 'Send Command',
            acceptButtonText: 'Send',
            acceptButtonIcon: 'save',
            modalClass: 'modal-sm',
            device,
            onCommandSelected: (command) => {
                console.log('onCommandSelected', command);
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
        this.selectedColumn = device.meta.device_command ?? [];
        this.commands = device.meta.commands ?? [];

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

                device.set('meta', { device_command: this.selectedColumn, commands: this.commands });

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`Assign Commands (${device.device_name} [${device.device_id}]) added to vehicle devices.`);
                        return this.hostRouter.refresh().finally(() => {
                            done();
                        });
                        done();
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    async getAllDeviceCommands(deviceType) {
        let columnsCommand = [];

        try {
            const data = await this.fetch.get(
                'devices/commands/all',
                { device_type: deviceType },
                {
                    namespace: 'flespi/int/v1',
                }
            );

            columnsCommand = data.result[0].commands;
            columnsCommand.forEach((item) => {
                item['value'] = false;
            });
        } catch (error) {
            console.error(error);
        }

        return columnsCommand;
    }

    async getAllDevices() {
        try {
            const response = await this.fetch.get(
                'devices',
                {},
                {
                    namespace: 'flespi/int/v1',
                }
            );

            if (response && response.result) {
                return response.result;
            }
        } catch (error) {
            console.error('Error while fetching devices:', error);
        }
        return [];
    }
}
