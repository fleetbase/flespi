import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { isArray } from '@ember/array';
import { task } from 'ember-concurrency';
import { format, isValid } from 'date-fns';
import getDeviceLocations from '../utils/get-device-locations';
import groupReadings from '../utils/group-readings';

const NAMESPACE = 'flespi/int/v1';
const PROVIDER = 'flespi';
const HIDDEN_GROUPS = ['din', 'dout', 'record', 'report', 'server', 'timestamp'];

function lastSeen(device) {
    const stamp = device.data?.timestamp ? new Date(Number(device.data.timestamp) * 1000) : null;
    return stamp && isValid(stamp) ? format(stamp, 'dd MMM HH:mm') : '';
}

/**
 * Fleet-Ops › vehicle sheet › Flespi: the flespi devices in this vehicle, as Fleet-Ops devices whose
 * provider is flespi. A device opens in a sheet with the commands it can be sent (set up in
 * Settings › Flespi, or given to it earlier) and its latest readings; a device from the flespi account
 * is added in another sheet.
 */
export default class FlespiDeviceManagementComponent extends Component {
    @service store;
    @service fetch;
    @service notifications;
    @service abilities;

    locations = getDeviceLocations();

    @tracked devices = [];
    @tracked openDevice = null;
    @tracked commands = [];
    @tracked confirming = null;
    @tracked removing = false;

    /** The new device being added, until it is saved. */
    @tracked adding = null;

    constructor() {
        super(...arguments);
        this.load.perform();
    }

    get vehicle() {
        return this.args.resource ?? this.args.vehicle ?? this.args.model;
    }

    get canCreate() {
        return this.abilities.can('fleet-ops create device');
    }

    get canDelete() {
        return this.abilities.can('fleet-ops delete device');
    }

    get canSend() {
        return this.abilities.can('fleet-ops update device');
    }

    get rows() {
        return this.devices.map((device) => ({
            device,
            id: device.id,
            name: device.name || device.device_id,
            location: this.locations.find(({ slug }) => slug === device.location)?.name ?? '',
            seen: lastSeen(device),
            online: Boolean(device.online),
        }));
    }

    get openReadings() {
        return this.openDevice ? groupReadings(this.openDevice.data ?? {}).filter(({ name }) => !HIDDEN_GROUPS.includes(name)) : [];
    }

    get openLocation() {
        return this.locations.find(({ slug }) => slug === this.openDevice?.location)?.name;
    }

    /** Sheets go on the canvas, beside the vehicle's sheet rather than inside it. */
    get sheetHost() {
        return document.querySelector('.fb-canvas') ?? document.body;
    }

    get addCanSave() {
        return Boolean(this.adding?.flespiDevice);
    }

    @task *load() {
        if (!this.vehicle?.id) {
            return;
        }
        try {
            const devices = yield this.store.query('device', { vehicle: this.vehicle.id, provider: PROVIDER, limit: 100 });
            this.devices = devices.toArray ? devices.toArray() : [...devices];
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *loadCommands(device) {
        this.commands = [];
        try {
            const configured = yield this.fetch.get('devices/configured-commands', { device_id: device.device_id }, { namespace: NAMESPACE });
            const assigned = (device.meta?.assignedCommands ?? []).filter((command) => typeof command?.name === 'string');
            const byName = new Map();
            for (const command of [...(isArray(configured) ? configured : []), ...assigned]) {
                if (!byName.has(command.name)) {
                    byName.set(command.name, { name: command.name, payload: command.payload, wait_ack: Boolean(command.wait_ack) });
                }
            }
            this.commands = [...byName.values()];
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *send(command) {
        const device = this.openDevice;
        try {
            yield this.fetch.post(
                `devices/${device.device_id}/send-command`,
                { device_id: device.device_id, command_name: 'custom', command_properties: { payload: command.payload, wait_ack: command.wait_ack } },
                { namespace: NAMESPACE }
            );
            this.notifications.success(`${command.name} sent to ${device.name || device.device_id}.`);
        } catch (error) {
            this.notifications.serverError(error);
        } finally {
            this.confirming = null;
        }
    }

    @task *remove() {
        const device = this.openDevice;
        try {
            yield device.destroyRecord();
            this.notifications.success(`${device.name || device.device_id} removed.`);
            this.closeDevice();
            this.devices = this.devices.filter((existing) => existing !== device);
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *saveNew() {
        const { flespiDevice, location } = this.adding;
        const device = this.store.createRecord('device', {
            provider: PROVIDER,
            name: flespiDevice.name,
            device_id: String(flespiDevice.id),
            serial_number: flespiDevice.configuration?.ident ?? null,
            type: flespiDevice.device_type_id ? String(flespiDevice.device_type_id) : null,
            location: location || null,
            status: 'active',
            attachable_type: 'fleet-ops:vehicle',
            attachable_uuid: this.vehicle.id,
        });
        try {
            yield device.save();
            this.notifications.success(`${device.name || device.device_id} added to ${this.vehicle.displayName ?? this.vehicle.name ?? 'the vehicle'}.`);
            this.adding = null;
            this.load.perform();
        } catch (error) {
            device.unloadRecord?.();
            this.notifications.serverError(error);
        }
    }

    @action viewDevice(row) {
        this.adding = null;
        this.openDevice = row.device;
        this.confirming = null;
        this.removing = false;
        this.loadCommands.perform(row.device);
    }

    @action closeDevice() {
        this.openDevice = null;
        this.confirming = null;
        this.removing = false;
    }

    @action askSend(command) {
        this.confirming = command.name;
    }

    @action cancelSend() {
        this.confirming = null;
    }

    @action toggleRemoving() {
        this.removing = !this.removing;
    }

    @action startAdd() {
        this.closeDevice();
        this.adding = { flespiDevice: null, location: null };
    }

    @action closeAdd() {
        this.adding = null;
    }

    @action setFlespiDevice(flespiDevice) {
        this.adding = { ...this.adding, flespiDevice };
    }

    @action setLocation(event) {
        this.adding = { ...this.adding, location: event.target.value || null };
    }
}
