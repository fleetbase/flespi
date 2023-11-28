import Service from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, setProperties } from '@ember/object';
import { isArray } from '@ember/array';
import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';
import getFlespiDeviceFields from '../utils/get-flespi-device-fields';
import setupFlespiDevice from '../utils/setup-flespi-device';

export default class FlespiService extends Service {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service universe;

    @action async loadDevicesForVehicle(vehicleUuid) {
        let responseDevices = [];

        await this.store.query('vehicle-device', { vehicle_uuid: vehicleUuid }).then((devices) => {
            responseDevices = devices.toArray().map(setupFlespiDevice);
        });

        return responseDevices;
    }

    @action sendCommand(device) {
        const assignedCommands = getWithDefault(device, 'meta.assignedCommands', []);

        this.modalsManager.show('modals/send-command-form', {
            title: 'Send Command',
            acceptButtonText: 'Execute',
            acceptButtonIcon: 'play',
            modalClass: 'modal-sm',
            selectedCommand: null,
            device,
            assignedCommands,
            confirm: async (modal, done) => {
                modal.startLoading();

                const selectedCommand = modal.getOption('selectedCommand');
                return this.sendCommandToServer(device, selectedCommand);
            },
        });
    }

    @action sendCommandFromDevice(device, command, options = {}) {
        this.modalsManager.confirm({
            title: `Are you sure you would like to execute the command: ${command.name}?`,
            body: `Command Name: ${command.name}`,
            acceptButtonText: 'Execute',
            acceptButtonIcon: 'play',
            confirm: (modal, done) => {
                modal.startLoading();
                return this.sendCommandToServer(device, command);
            },
            ...options,
        });
    }

    sendCommandToServer(device, command, commandProperties = {}) {
        const data = {
            device_id: device.device_id,
            command_name: 'custom',
            command_properties: {
                payload: command.payload,
                wait_ack: command.wait_ack,
            },
        };

        return this.fetch
            .post(`devices/${device.id}/send-command`, data, { namespace: 'flespi/int/v1' })
            .then(() => {
                this.notifications.success(`Command: [${command.name}] successfully sent.`);
            })
            .catch((error) => {
                this.notifications.serverError(error);
            });
    }

    @action assignCommandsToVehicle(vehicle, options = {}) {
        this.modalsManager.show('modals/assign-commands-to-vehicle', {
            title: `Assign Commands to ${vehicle.displayName}`,
            acceptButtonText: 'Assign Commands',
            modalClass: 'modal-md',
            selectedDevice: null,
            assignedCommands: [],
            deviceCommands: [],
            vehicle,
            onDeviceSelection: async (device) => {
                // start loading
                this.modalsManager.startLoading();
                // load commands from settings
                const assignCommands = getWithDefault(device, 'meta.assignedCommands', []);
                const deviceCommands = await this.loadDeviceCommands(device, assignCommands);
                // stop loading
                this.modalsManager.stopLoading();
                // set the selected device commands
                this.modalsManager.setOption('deviceCommands', deviceCommands);
                // set the selected device
                this.modalsManager.setOption('selectedDevice', device);
                // Set the selected device
                this.modalsManager.setOption('assignedCommands', assignedCommands);
            },
            assignCommand: (command, selected) => {
                const assignedCommands = this.modalsManager.getOption('assignedCommands');
                const assignedCommand = assignedCommands.find((matchingCommand) => matchingCommand.name === command.name);

                if (assignedCommand) {
                    setProperties(assignedCommand, { selected });
                }

                setProperties(command, { selected });

                if (selected) {
                    assignedCommands.pushObject(command);
                } else {
                    assignedCommands.removeObject(assignedCommand);
                }
            },
            createCommand: () => {
                const assignedCommands = this.modalsManager.getOption('assignedCommands');
                const command = { name: null, payload: null, wait_ack: false };
                assignedCommands.pushObject(command);
            },
            removeCommand: (index) => {
                const assignedCommands = this.modalsManager.getOption('assignedCommands');
                assignedCommands.removeAt(index);
            },
            confirm: (modal, done) => {
                // Get the selected device
                const selectedDevice = this.modalsManager.getOption('selectedDevice');

                // If no device selected just close modal
                if (!selectedDevice) {
                    return done();
                }

                // Get assigned commands
                const assignedCommands = this.modalsManager.getOption('assignedCommands');

                // Start loading indicator
                modal.startLoading();

                // Save the selected commands to the selected device
                selectedDevice.set('meta', { assignedCommands });

                // Save changes to server
                return selectedDevice
                    .save()
                    .then((device) => {
                        this.notifications.success(`Commands assigned to (${device.device_name} [${device.device_id}]) on vehicle ${vehicle.displayName}.`);
                        // rebuild the vehicle context menu
                        // only if options.layer and options.contextmenuService is provided
                        const { layer, contextmenuService } = options;

                        // Rebing contextmenu with new commands assigned to device
                        if (layer && contextmenuService) {
                            this.bindDeviceCommandsToContextmenu(layer, device, contextmenuService);
                        }
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    bindDeviceCommandsToContextmenu(layer, device, contextmenuService) {
        const assignedCommands = getWithDefault(device, 'meta.assignedCommands', []);

        if (contextmenuService) {
            const contextmenuRegistry = contextmenuService.findRegistryByLayer(layer);

            // If we have the registry we can get the `contextmenuItem`
            if (contextmenuRegistry) {
                let { contextmenuItems } = contextmenuRegistry;

                // insert commands to context menu
                if (isArray(assignedCommands)) {
                    contextmenuItems = [
                        ...contextmenuItems.filter((menuItem) => typeof menuItem.text === 'string' && !menuItem.text.includes(device.device_name)),
                        ...assignedCommands.map((command) => {
                            return {
                                text: `${device.device_name}: ${command.name}`,
                                callback: () => {
                                    return this.sendCommandFromDevice(device, command);
                                },
                            };
                        }),
                    ];

                    // rebind menu items to layer
                    contextmenuService.rebindContextMenu(layer, contextmenuItems);
                }
            }
        }
    }

    @action async assignCommands(device) {
        const assignedCommands = getWithDefault(device, 'meta.assignedCommands', []);
        const deviceCommands = await this.loadDeviceCommands(device, assignedCommands);

        this.modalsManager.show('modals/assign-commands', {
            title: 'Assign Commands',
            acceptButtonText: 'Save Changes',
            acceptButtonIcon: 'save',
            modalClass: 'modal-md',
            deviceCommands,
            assignedCommands,
            device,
            assignCommand: (command, selected) => {
                const assignedCommand = assignedCommands.find((matchingCommand) => matchingCommand.name === command.name);

                if (assignedCommand) {
                    setProperties(assignedCommand, { selected });
                }

                setProperties(command, { selected });

                if (selected) {
                    assignedCommands.pushObject(command);
                } else {
                    assignedCommands.removeObject(assignedCommand);
                }
            },
            confirm: (modal, done) => {
                modal.startLoading();

                // set the assigned commands
                device.set('meta', { assignedCommands });

                return device
                    .save()
                    .then((device) => {
                        this.notifications.success(`Assign Commands (${device.device_name} [${device.device_id}]) saved for this device.`);
                        return this.hostRouter.refresh();
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    loadDeviceCommands(device, assignedCommands = []) {
        return this.fetch.get('settings', {}, { namespace: 'flespi/int/v1' }).then(({ deviceCommands }) => {
            return isArray(deviceCommands)
                ? deviceCommands
                      .filter((command) => command.device_id === device.device_id)
                      .map((command) => {
                          if (assignedCommands.find((assignedCommand) => assignedCommand.name === command.name)) {
                              command.selected = true;
                          }

                          return command;
                      })
                : [];
        });
    }

    getDeviceCommands(device, params = {}) {
        return this.fetch.get(`devices/${device.device_id}/commands`, params, { namespace: 'flespi/int/v1' });
    }

    getAllDevices(params = {}) {
        return this.fetch.get('devices', params, { namespace: 'flespi/int/v1' });
    }

    createDevice(data = {}) {
        return this.fetch.get('devices', data, { namespace: 'flespi/int/v1' });
    }

    updateDevice(id, data = {}) {
        return this.fetch.get(`devices/${id}`, data, { namespace: 'flespi/int/v1' });
    }
}
