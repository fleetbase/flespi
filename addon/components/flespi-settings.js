import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, set, setProperties } from '@ember/object';
import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';

export default class FlespiSettingsComponent extends Component {
    @service fetch;
    @service notifications;
    @tracked streamUrl;
    @tracked accessToken;
    @tracked error;
    @tracked eventSettings = [];
    @tracked eventProperties = [];
    @tracked deviceCommands = [];
    @tracked filteredEvents = [];
    @tracked eventSeverityOptions = ['1', '2', '3', '4'];
    @tracked isLoading = false;

    constructor() {
        super(...arguments);
        this.loadFlespiOptions();
        this.loadFlespiEventProperties();
    }

    loadFlespiEventProperties() {
        this.fetch
            .get('events/properties', {}, { namespace: 'flespi/int/v1' })
            .then((eventProperties) => {
                this.eventProperties = eventProperties;
            })
            .catch((error) => {
                this.notifications.serverError(error);
            });
    }

    loadFlespiOptions() {
        this.fetch
            .get('settings', {}, { namespace: 'flespi/int/v1' })
            .then(({ accessToken, streamUrl, eventSettings, deviceCommands, filteredEvents, error }) => {
                this.accessToken = accessToken;
                this.streamUrl = streamUrl;
                this.eventSettings = eventSettings;
                this.filteredEvents = filteredEvents;
                this.deviceCommands = deviceCommands;
                this.error = error;
            })
            .catch((error) => {
                this.notifications.serverError(error);
            });
    }

    @action save() {
        this.isLoading = true;

        this.fetch
            .post(
                'settings',
                { accessToken: this.accessToken, streamUrl: this.streamUrl, eventSettings: this.eventSettings, filteredEvents: this.filteredEvents, deviceCommands: this.deviceCommands },
                { namespace: 'flespi/int/v1' }
            )
            .then(({ accessToken, streamUrl, eventSettings, filteredEvents, deviceCommands }) => {
                this.accessToken = accessToken;
                this.streamUrl = streamUrl;
                this.eventSettings = eventSettings;
                this.filteredEvents = filteredEvents;
                this.deviceCommands = deviceCommands;
                this.notifications.success('Flespi configuration saved successfully.');
            })
            .catch((error) => {
                this.notifications.serverError(error);
            })
            .finally(() => {
                this.isLoading = false;
            });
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
