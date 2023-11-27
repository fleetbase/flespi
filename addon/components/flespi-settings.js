import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';

export default class FlespiSettingsComponent extends Component {
    @service fetch;
    @service notifications;
    @tracked streamUrl;
    @tracked eventSettings = [];
    @tracked eventDevices = [];
    @tracked filteredEvents = [];
    @tracked eventSeverityOptions = [1, 2, 3, 4];
    @tracked isLoading = false;

    constructor() {
        super(...arguments);
        this.loadFlespiOptions();
    }

    loadFlespiOptions() {
        this.fetch
            .get('settings', {}, { namespace: 'flespi/int/v1' })
            .then(({ streamUrl, eventSettings, eventDevices, filteredEvents }) => {
                this.streamUrl = streamUrl;
                this.eventSettings = eventSettings;
                this.filteredEvents = filteredEvents;
                this.eventDevices = eventDevices;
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
                { streamUrl: this.streamUrl, eventSettings: this.eventSettings, filteredEvents: this.filteredEvents, eventDevices: this.eventDevices },
                { namespace: 'flespi/int/v1' }
            )
            .then(({ streamUrl, eventSettings }) => {
                this.streamUrl = streamUrl;
                this.eventSettings = eventSettings;
                this.filteredEvents = filteredEvents;
                this.eventDevices = eventDevices;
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
        const eventConfig = { code: null, alias: null, din_alias: null, dout_alias: null, severity: null };
        this.eventSettings.pushObject(eventConfig);
    }

    @action removeEventConfig(index) {
        this.eventSettings.removeAt(index);
    }

    @action addEvent(eventCode) {
        this.filteredEvents.pushObject(eventCode);
    }

    @action createDevice() {
        const eventDevices = { name: null, payload: null, wait_ack: false };
        this.eventDevices.pushObject(eventDevices);
    }

    @action removeDevice(index) {
        this.eventDevices.removeAt(index);
    }

    /**
     * Remove a tag from the issue tags.
     *
     * @param {Number} index
     * @memberof IssueFormPanelComponent
     */
    @action removeEvent(index) {
        this.filteredEvents.removeAt(index);
    }
}
