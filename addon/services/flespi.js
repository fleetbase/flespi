import Service, { inject as service } from '@ember/service';
import { action } from '@ember/object';

const NAMESPACE = 'flespi/int/v1';

/**
 * The flespi account, as the console reaches it through this extension's API.
 * Settings, alarms and a vehicle's devices are handled by their own components.
 */
export default class FlespiService extends Service {
    @service fetch;

    /** The devices in the organization's flespi account. */
    @action getAllDevices(params = {}) {
        return this.fetch.get('devices', params, { namespace: NAMESPACE });
    }

    /** The commands set up in Settings › Flespi, for one flespi device when its id is given. */
    @action getConfiguredCommands(deviceId = null) {
        return this.fetch.get('devices/configured-commands', deviceId ? { device_id: deviceId } : {}, { namespace: NAMESPACE });
    }

    /** Sends a command set up in Settings › Flespi to a flespi device. */
    @action sendCommand(deviceId, command) {
        return this.fetch.post(
            `devices/${deviceId}/send-command`,
            { device_id: deviceId, command_name: 'custom', command_properties: { payload: command.payload, wait_ack: Boolean(command.wait_ack) } },
            { namespace: NAMESPACE }
        );
    }
}
