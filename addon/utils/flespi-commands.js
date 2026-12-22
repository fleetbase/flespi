import { isArray } from '@ember/array';

const NAMESPACE = 'flespi/int/v1';

/**
 * The commands a flespi device can be sent: those set up for it in Settings › Flespi, then any it
 * was given by an earlier version of the extension (`meta.assignedCommands`), one per name.
 */
export async function loadDeviceCommands(fetch, device) {
    const configured = await fetch.get('devices/configured-commands', { device_id: device.device_id }, { namespace: NAMESPACE });
    const assigned = (device.meta?.assignedCommands ?? []).filter((command) => typeof command?.name === 'string');
    const byName = new Map();
    for (const command of [...(isArray(configured) ? configured : []), ...assigned]) {
        if (command?.name && !byName.has(command.name)) {
            byName.set(command.name, { name: command.name, payload: command.payload, wait_ack: Boolean(command.wait_ack) });
        }
    }
    return [...byName.values()];
}

/** Sends a command to a flespi device through this extension's API. */
export function sendDeviceCommand(fetch, device, command) {
    return fetch.post(
        `devices/${device.device_id}/send-command`,
        { device_id: device.device_id, command_name: 'custom', command_properties: { payload: command.payload, wait_ack: Boolean(command.wait_ack) } },
        { namespace: NAMESPACE }
    );
}

export default loadDeviceCommands;
