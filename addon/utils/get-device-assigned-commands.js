import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';
import { isArray } from '@ember/array';
import { get } from '@ember/object';

export default function getDeviceAssignedCommands(device) {
    const commands = [];

    if (!device.meta) {
        return [];
    }

    // get device assigned commands from meta
    const assignedCommands = getWithDefault(device.meta, 'assignedCommands', []).filter((command) => typeof get(command, 'schema.title') === 'string');

    // iterate over assigned commands
    if (isArray(assignedCommands)) {
        for (let j = 0; j < assignedCommands.length; j++) {
            const _command = assignedCommands.objectAt(j);
            if (!_command) {
                continue;
            }

            // Create copy of command
            const command = { ..._command };

            // set device to command
            command.device = device;
            // push
            commands.pushObject(command);
        }
    }

    return commands;
}
