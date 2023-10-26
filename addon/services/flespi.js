import Service from '@ember/service';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { isArray } from '@ember/array';
import getFlespiDeviceFields from '../utils/get-flespi-device-fields';
import groupProperties from '../utils/group-properties';

export default class FlespiService extends Service {
    @service store;
    @service modalsManager;
    @service notifications;
    @service fetch;
    @service hostRouter;
    @service universe;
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
                device.dataGroup = groupProperties(device.data);
                console.log('[dataGroup]', device.dataGroup);
                return device;
            });
        });

        return responseDevices;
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

                return this.fetch
                    .post(
                        `devices/${device.device_id}/send-command`,
                        {
                            command_name: this.selectedCommand.name,
                            command_properties: this.commandProperties,
                        },
                        {
                            namespace: 'flespi/int/v1',
                        }
                    )
                    .then((response) => {
                        console.log(response);
                        this.notifications.success(`${this.selectedCommand.label} executed to device: ${device.name}.`);
                    })
                    .catch((error) => {
                        modal.stopLoading();
                        this.notifications.serverError(error, 'Unable to send the command.');
                    });
            },
        });
    }

    @action sendCommandWip(device, options = {}) {
        // hotfix set default command
        if (options.command) {
            this.selectedCommand = options.command;
        }

        console.log('default selectedCommand', this.selectedCommand);

        this.modalsManager.show('modals/command-form', {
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

    @action sendCommandFromDevice(device, command, options = {}) {
        this.modalsManager.confirm({
            title: `Are you sure you would like to execute the command: ${command.schema.title}?`,
            body: `Command Name: ${command.name}`,
            acceptButtonText: 'Execute',
            acceptButtonIcon: 'play',
            confirm: (modal, done) => {
                done();
                return this.executeCommand(device, command);
            },
            ...options,
        });
    }

    @action executeCommand(device, command) {
        this.modalsManager.show('modals/command-form', {
            title: command.schema.title,
            modalClass: 'modal-xs',
            command,
            device,
            commandProperties: {},
            onCommandPropertiesUpdated: (commandProperties) => {
                this.modalsManager.setOption('commandProperties', commandProperties);
            },
            confirm: (modal) => {
                // Start loading indicator
                modal.startLoading();

                // Get selected command properties
                const commandProperties = modal.getOption('commandProperties');

                // Send command to server for execution
                return this.sendCommandToServer(device, command, commandProperties)
                    .catch((error) => {
                        this.notifications.serverError(error);
                    })
                    .then(({ errors, result }) => {
                        // Handle errors
                        if (isArray(errors) && errors.length) {
                            return errors.forEach(({ reason }) => {
                                this.notifications.error(reason);
                            });
                        }

                        // Handle success
                    });
            },
        });
    }

    sendCommandToServer(device, command, commandProperties = {}) {
        const data = {
            device_id: device.device_id,
            command_name: command.name,
            command_properties: commandProperties,
        };

        return this.fetch.post('devices/send-command', data, { namespace: 'flespi/int/v1' });
    }

    @action assignCommandsToVehicle(vehicle, options = {}) {
        const updatedSelectedCommands = (commands) => {
            this.modalsManager.setOption('selectedCommands', commands);
            this.modalsManager.setOption(
                'selectedCommandNames',
                commands.map((cmd) => cmd.name)
            );
        };

        this.modalsManager.show('modals/assign-commands-to-vehicle', {
            title: `Assign Commands to ${vehicle.displayName}`,
            acceptButtonText: 'Assign Commands',
            modalClass: 'modal-sm',
            vehicle,
            selectedDevice: null,
            commands: [],
            selectedCommands: [],
            selectedCommandNames: [],
            onCommandSelected: (command) => {
                const selectedCommands = this.modalsManager.getOption('selectedCommands');

                if (selectedCommands.includes(command)) {
                    selectedCommands.removeObject(command);
                } else {
                    selectedCommands.pushObject(command);
                }

                updatedSelectedCommands(selectedCommands);
            },
            onDeviceSelection: (deviceId) => {
                // Get the device model instance from the ID
                const device = this.store.peekRecord('vehicle-device', deviceId);

                // Set already selected commands
                if (isArray(device.meta.assignedCommands)) {
                    updatedSelectedCommands(device.meta.assignedCommands);
                }

                // Set the selected device
                this.modalsManager.setOption('selectedDevice', device);

                // Start loading indicator for modal
                this.modalsManager.startLoading();

                // Get the device commands
                return this.getDeviceCommands(device)
                    .then((commands) => {
                        this.modalsManager.setOption('commands', commands);
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    })
                    .finally(() => {
                        this.modalsManager.stopLoading();
                    });
            },
            confirm: (modal) => {
                const selectedCommands = modal.getOption('selectedCommands');
                const allCommands = modal.getOption('commands');
                const selectedDevice = modal.getOption('selectedDevice');

                // Start loading indicator
                modal.startLoading();

                // Save the selected commands to the selected device
                selectedDevice.set('meta', { assignedCommands: selectedCommands, commands: allCommands });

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
        const commands = device.meta.assignedCommands;

        if (contextmenuService) {
            const contextmenuRegistry = contextmenuService.findRegistryByLayer(layer);

            // If we have the registry we can get the `contextmenuItem`
            if (contextmenuRegistry) {
                let { contextmenuItems } = contextmenuRegistry;

                // insert commands to context menu
                if (isArray(commands)) {
                    contextmenuItems = [
                        ...contextmenuItems.filter((menuItem) => typeof menuItem.text === 'string' && !menuItem.text.includes(device.device_name)),
                        ...commands.map((command) => {
                            return {
                                text: `${device.device_name}: ${command.schema.title}`,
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

    @action assignCommands(device) {
        this.selectedColumn = device.meta.assignedCommands ?? [];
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

                device.set('meta', { assignedCommands: this.selectedColumn, commands: this.commands });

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
