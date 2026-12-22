import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';
import groupReadings from '../utils/group-readings';
import { loadDeviceCommands, sendDeviceCommand } from '../utils/flespi-commands';

const HIDDEN_GROUPS = ['din', 'dout', 'record', 'report', 'server', 'timestamp'];

/**
 * Fleet-Ops › device sheet › flespi: what this extension adds to a flespi device: the commands set
 * up for it in Settings › Flespi, sent after a confirm, and its latest readings grouped.
 */
export default class FlespiDeviceTabComponent extends Component {
    @service fetch;
    @service notifications;
    @service abilities;

    @tracked commands = [];
    @tracked confirming = null;

    constructor() {
        super(...arguments);
        if (this.device?.device_id) {
            this.loadCommands.perform();
        }
    }

    get device() {
        return this.args.resource ?? this.args.device ?? this.args.model;
    }

    get canSend() {
        return this.abilities.can('fleet-ops update device');
    }

    get readings() {
        return groupReadings(this.device?.data ?? {}).filter(({ name }) => !HIDDEN_GROUPS.includes(name));
    }

    @task *loadCommands() {
        try {
            this.commands = yield loadDeviceCommands(this.fetch, this.device);
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *send(command) {
        try {
            yield sendDeviceCommand(this.fetch, this.device, command);
            this.notifications.success(`${command.name} sent to ${this.device.name || this.device.device_id}.`);
        } catch (error) {
            this.notifications.serverError(error);
        } finally {
            this.confirming = null;
        }
    }

    @action askSend(command) {
        this.confirming = command.name;
    }

    @action cancelSend() {
        this.confirming = null;
    }
}
