import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';
import { isArray } from '@ember/array';
import { get } from '@ember/object';

export default function getDeviceAssignedCommands(device) {
    const commands = [];

    if (!device.meta) {
        return [];
    }

    // get device assigned commands from meta
    const assignedCommands = getWithDefault(device.meta, 'device_command', []).filter((command) => typeof get(command, 'schema.title') === 'string');

    // iterate over assigned commands
    if (isArray(assignedCommands)) {
        for (let j = 0; j < assignedCommands.length; j++) {
            const command = assignedCommands.objectAt(j);
            // set device to command
            command.device = device;
            // push
            commands.pushObject(command);
        }
    }

    return commands;
}
