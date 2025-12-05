import getVehicleCommands from '../utils/get-vehicle-commands';
import { isArray } from '@ember/array';

export function initialize(engine) {
    const universe = engine.lookup('service:universe');
    const flespiService = engine.lookup('service:flespi');
    if (!flespiService || !universe) return;

    // When the vehicle contextmenu is created for a vehicle then register device commands
    universe.on('fleet-ops:contextmenu:vehicle.created', ({ vehicle, contextmenuItems, layer }, contextmenuService) => {
        // get all commands for vehicle
        const commands = getVehicleCommands(vehicle);

        // Insert commands to context menu
        if (isArray(commands)) {
            contextmenuItems = [
                ...contextmenuItems,
                ...commands.map((command) => {
                    return {
                        text: `${command.device.device_name}: ${command.name}`,
                        callback: () => {
                            return flespiService.sendCommandFromDevice(command.device, command);
                        },
                    };
                }),
            ];

            // Rebind menu items to layer
            contextmenuService.rebindContextMenu(layer, contextmenuItems);
        }
    });
}

export default {
    initialize,
};
