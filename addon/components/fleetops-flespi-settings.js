import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, set, setProperties } from '@ember/object';
import { getOwner } from '@ember/application';
import { task } from 'ember-concurrency';
import FlespiDeviceSelectComponent from './flespi-device-select';
import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';

export default class FleetopsFlespiSettingsComponent extends Component {
    @service fetch;
    @service notifications;
    @service universe;
    @tracked streamUrl;
    @tracked streamName;
    @tracked accessToken;
    @tracked error;
    @tracked eventSettings = [];
    @tracked eventProperties = [];
    @tracked deviceCommands = [];
    @tracked filteredEvents = [];
    @tracked eventSeverityOptions = ['1', '2', '3', '4'];

    constructor() {
        super(...arguments);
        // this._registerDeviceSelectComponent();
        this.getFlespiOptions.perform();
        this.getFlespiEventProperties.perform();
    }

    // _registerDeviceSelectComponent() {
    //     const owner = getOwner(this);
    //     this.universe.registerComponentToEngineInstance(owner, FlespiDeviceSelectComponent);
    // }

    @task *getFlespiEventProperties() {
        try {
            this.eventProperties = yield this.fetch.get('events/properties', {}, { namespace: 'flespi/int/v1' });
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *getFlespiOptions() {
        try {
            const { accessToken, streamUrl, streamName, eventSettings, deviceCommands, filteredEvents, error } = yield this.fetch.get('settings', {}, { namespace: 'flespi/int/v1' });
            this.accessToken = accessToken;
            this.streamUrl = streamUrl;
            this.streamName = streamName;
            this.eventSettings = eventSettings;
            this.filteredEvents = filteredEvents;
            this.deviceCommands = deviceCommands;
            this.error = error;
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *save() {
        try {
            const { accessToken, streamUrl, streamName, eventSettings, filteredEvents, deviceCommands, error } = yield this.fetch.post(
                'settings',
                {
                    accessToken: this.accessToken,
                    streamUrl: this.streamUrl,
                    streamName: this.streamName,
                    eventSettings: this.eventSettings,
                    filteredEvents: this.filteredEvents,
                    deviceCommands: this.deviceCommands,
                },
                { namespace: 'flespi/int/v1' }
            );
            this.accessToken = accessToken;
            this.streamUrl = streamUrl;
            this.streamName = streamName;
            this.eventSettings = eventSettings;
            this.filteredEvents = filteredEvents;
            this.deviceCommands = deviceCommands;
            this.error = error;
            this.notifications.success('Flespi configuration saved successfully.');
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *resetPrimaryStreamUrl() {
        try {
            const { streamUrl, error } = yield this.fetch.post(
                'reset-primary-stream-url',
                {
                    accessToken: this.accessToken,
                    streamUrl: this.streamUrl,
                    streamName: this.streamName,
                },
                { namespace: 'flespi/int/v1' }
            );
            this.streamUrl = streamUrl;
            this.error = error;
            this.notifications.success('Flespi primary stream webhook URL reset.');
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @action createEventConfig() {
        const eventConfig = { matcher: { key: null, comparator: '=', value: null }, severity: null, aliases: [] };
        this.eventSettings.pushObject(eventConfig);
    }

    @action removeEventConfig(index) {
        this.eventSettings.removeAt(index);
    }

    @action updateObjectProperty(event, property, value) {
        set(event, property, value);
    }

    @action addEventAlias(event) {
        getWithDefault(event, 'aliases', []).pushObject({
            property: null,
            value: null,
        });
    }

    @action removeEventAlias(event, alias) {
        getWithDefault(event, 'aliases', []).removeObject(alias);
    }

    @action addEvent(eventCode) {
        this.filteredEvents.pushObject(eventCode);
    }

    @action removeEvent(index) {
        this.filteredEvents.removeAt(index);
    }

    @action createDeviceCommand() {
        const command = { name: null, payload: null, wait_ack: false, device_id: null };
        this.deviceCommands.pushObject(command);
    }

    @action removeDeviceCommand(index) {
        this.deviceCommands.removeAt(index);
    }

    @action setCommandDevice(command, device) {
        setProperties(command, { device, device_id: device.id });
    }
}
