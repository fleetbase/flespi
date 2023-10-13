import getDeviceAssignedCommands from './get-device-assigned-commands';
import { isArray } from '@ember/array';

export default function getVehicleCommands(vehicle) {
    const commands = [];

    if (isArray(vehicle.devices)) {
        // iterate over devices to get commands from each
        for (let i = 0; i < vehicle.devices.length; i++) {
            const device = vehicle.devices.objectAt(i);
            // add device commands
            commands.pushObjects(getDeviceAssignedCommands(device));
        }
    }

    return commands;
}
