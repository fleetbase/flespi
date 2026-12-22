import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

const NAMESPACE = 'flespi/int/v1';

/** The severities an event rule can give, lowest first. */
export const SEVERITIES = [
    { value: '1', label: '1 · Low' },
    { value: '2', label: '2 · Medium' },
    { value: '3', label: '3 · High' },
    { value: '4', label: '4 · Critical' },
];

const copy = (value) => JSON.parse(JSON.stringify(value ?? null));

function blankRule() {
    return { matcher: { key: null, comparator: '=', value: '' }, severity: null, aliases: [] };
}

function blankCommand() {
    return { device: null, device_id: null, name: '', payload: '', wait_ack: false };
}

/**
 * Fleet-Ops › Settings › Flespi. The flespi account is one of Fleet-Ops' own flespi connections
 * (Connectivity › Telematics); on top of it this page sets the stream that sends device messages to
 * this console, the rules that name and rank flespi events as alarms, which events are kept, and the
 * commands that can be sent to devices. Everything is saved together from the console's settings bar; a rule or a command is
 * edited in a sheet and joins the unsaved changes when it is applied.
 */
export default class FleetopsFlespiSettingsComponent extends Component {
    @service fetch;
    @service notifications;
    @service abilities;
    @service hostRouter;

    severities = SEVERITIES;
    payloadPlaceholder = '{ "text": "getinfo" }';

    @tracked loaded = false;
    @tracked loadFailed = false;
    @tracked error = null;

    /** The Fleet-Ops flespi connection chosen, and the organization's flespi connections. */
    @tracked telematic = null;
    @tracked connection = null;
    @tracked connections = [];
    @tracked legacyTokenSet = false;
    @tracked legacyTokenHint = null;
    @tracked movingToken = false;
    @tracked streamName = '';
    @tracked streamUrl = '';
    @tracked streamFound = false;
    @tracked streamSecured = false;
    @tracked eventSettings = [];
    @tracked filteredEvents = [];
    @tracked deviceCommands = [];
    @tracked eventProperties = [];

    /** What was last loaded or saved, to tell the changes and to discard them. */
    @tracked saved = null;

    /** The rule or command open in the sheet, a copy until it is applied, and where it goes. */
    @tracked ruleDraft = null;
    @tracked ruleIndex = null;
    @tracked commandDraft = null;
    @tracked commandIndex = null;

    constructor() {
        super(...arguments);
        this.load.perform();
        this.loadEventProperties.perform();
    }

    get canEdit() {
        return this.abilities.can('fleet-ops update telematics-settings');
    }

    get values() {
        return {
            telematic: this.telematic ?? null,
            streamName: this.streamName ?? '',
            streamUrl: this.streamUrl ?? '',
            eventSettings: this.eventSettings,
            filteredEvents: this.filteredEvents,
            deviceCommands: this.deviceCommands.map(({ device, device_id, name, payload, wait_ack }) => ({
                device: device ? { id: device.id, name: device.name } : null,
                device_id,
                name,
                payload,
                wait_ack: Boolean(wait_ack),
            })),
        };
    }

    /** The names of the settings changed since they were loaded or saved, for the settings bar. */
    get changes() {
        if (!this.saved) {
            return [];
        }

        const values = this.values;
        const names = {
            telematic: 'Connection',
            streamName: 'Stream name',
            streamUrl: 'Stream URL',
            eventSettings: 'Event rules',
            filteredEvents: 'Events to keep',
            deviceCommands: 'Commands',
        };
        return Object.keys(names)
            .filter((key) => JSON.stringify(values[key]) !== JSON.stringify(this.saved.values[key]))
            .map((key) => names[key]);
    }

    get canConnect() {
        return this.abilities.can('fleet-ops create telematic');
    }

    /** The connection picked in the page, saved or not. */
    get pickedConnection() {
        return this.connections.find((connection) => connection.uuid === this.telematic) ?? null;
    }

    /** Whether the extension can reach flespi once saved: a connection with a token, or an earlier token. */
    get isConnected() {
        return Boolean(this.pickedConnection?.has_token || (!this.telematic && this.legacyTokenSet));
    }

    get connectionSub() {
        if (!this.connections.length) {
            return 'Set one up in Connectivity › Telematics';
        }
        if (!this.pickedConnection) {
            return this.legacyTokenSet ? `Using an earlier token, ending in ${this.legacyTokenHint}` : 'Choose the flespi account to use';
        }
        return this.pickedConnection.has_token ? `Its token comes from the connection · ${this.pickedConnection.status ?? 'unknown'}` : 'This connection has no token yet';
    }

    get streamState() {
        if (!this.saved?.values.telematic && !this.legacyTokenSet) {
            return { tone: '', text: 'Not connected' };
        }
        if (!this.streamFound) {
            return { tone: 'is-warning', text: 'No stream with this name' };
        }
        return this.streamSecured ? { tone: 'is-success', text: 'Sends to this console, with its key' } : { tone: 'is-warning', text: 'No key: reset to secure it' };
    }

    get ruleRows() {
        return this.eventSettings.map((rule, index) => {
            const aliases = (rule.aliases ?? []).filter((alias) => alias?.value);
            return {
                index,
                rule,
                key: rule.matcher?.key,
                value: rule.matcher?.value,
                severity: this.severities.find(({ value }) => String(value) === String(rule.severity))?.label,
                name: aliases.map((alias) => alias.value).join(', '),
            };
        });
    }

    get commandRows() {
        return this.deviceCommands.map((command, index) => ({
            index,
            command,
            device: command.device?.name ? `${command.device.name} · ${command.device_id}` : command.device_id,
        }));
    }

    get ruleTitle() {
        return this.ruleIndex === null ? 'New event rule' : 'Event rule';
    }

    get ruleCanApply() {
        return Boolean(this.ruleDraft?.matcher?.key);
    }

    get commandTitle() {
        return this.commandIndex === null ? 'New command' : this.commandDraft?.name || 'Command';
    }

    get commandCanApply() {
        return Boolean(this.commandDraft?.device_id && this.commandDraft?.name?.trim());
    }

    @task *load() {
        try {
            const settings = yield this.fetch.get('settings', {}, { namespace: NAMESPACE });
            this.apply(settings);
            this.loadFailed = false;
        } catch (error) {
            this.loadFailed = true;
            this.notifications.serverError(error);
        } finally {
            this.loaded = true;
        }
    }

    @task *loadEventProperties() {
        try {
            this.eventProperties = (yield this.fetch.get('events/properties', {}, { namespace: NAMESPACE })) ?? [];
        } catch {
            // Without them a rule's property is typed in.
            this.eventProperties = [];
        }
    }

    @task *save() {
        try {
            const body = { ...this.values };
            const settings = yield this.fetch.post('settings', body, { namespace: NAMESPACE });
            this.apply(settings);
            this.notifications.success('Flespi settings saved.');
        } catch (error) {
            this.notifications.serverError(error);
            throw error;
        }
    }

    @task *resetPrimaryStreamUrl() {
        try {
            const settings = yield this.fetch.post('reset-primary-stream-url', { streamName: this.streamName }, { namespace: NAMESPACE });
            this.applyStream(settings);
            if (!settings.error) {
                this.notifications.success('The stream sends to this console, with its key.');
            }
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    /** Takes the stream the server answered with as the saved one, keeping other unsaved changes. */
    applyStream(settings = {}) {
        this.streamName = settings.streamName ?? this.streamName;
        this.streamUrl = settings.streamUrl ?? '';
        this.streamFound = Boolean(settings.streamFound);
        this.streamSecured = Boolean(settings.streamSecured);
        this.error = settings.error ?? null;
        if (this.saved) {
            this.saved = { values: { ...this.saved.values, streamName: this.streamName, streamUrl: this.streamUrl } };
        }
    }

    /** Takes the settings the server answered with as the saved ones. */
    apply(settings = {}) {
        this.connections = Array.isArray(settings.connections) ? settings.connections : [];
        this.connection = settings.connection ?? null;
        this.telematic = settings.connection?.uuid ?? null;
        this.legacyTokenSet = Boolean(settings.legacyTokenSet);
        this.legacyTokenHint = settings.legacyTokenHint ?? null;
        this.movingToken = false;
        this.streamName = settings.streamName ?? '';
        this.streamUrl = settings.streamUrl ?? '';
        this.streamFound = Boolean(settings.streamFound);
        this.streamSecured = Boolean(settings.streamSecured);
        this.error = settings.error ?? null;
        this.eventSettings = Array.isArray(settings.eventSettings) ? copy(settings.eventSettings) : [];
        this.filteredEvents = Array.isArray(settings.filteredEvents) ? [...settings.filteredEvents] : [];
        this.deviceCommands = Array.isArray(settings.deviceCommands) ? copy(settings.deviceCommands) : [];
        this.deviceCommands = copy(this.values.deviceCommands);
        this.saved = { values: copy(this.values) };
    }

    @action discard() {
        const { values } = this.saved;
        this.telematic = values.telematic;
        this.streamName = values.streamName;
        this.streamUrl = values.streamUrl;
        this.eventSettings = copy(values.eventSettings);
        this.filteredEvents = [...values.filteredEvents];
        this.deviceCommands = copy(values.deviceCommands);
        this.closeRule();
        this.closeCommand();
    }

    // Connection

    @action setText(property, event) {
        this[property] = event.target.value;
    }

    @action setTelematic(event) {
        this.telematic = event.target.value || null;
    }

    @action toggleMovingToken() {
        this.movingToken = !this.movingToken;
    }

    @task *moveToken() {
        try {
            const settings = yield this.fetch.post('move-token', { name: 'flespi' }, { namespace: NAMESPACE });
            this.apply(settings);
            this.notifications.success('The earlier token is now a flespi connection in Connectivity › Telematics.');
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @action connectFlespi() {
        this.hostRouter.transitionTo('console.fleet-ops.connectivity.telematics.index.new', { queryParams: { setupProvider: 'flespi' } });
    }

    @action openConnection() {
        const connection = this.pickedConnection;
        if (connection?.public_id) {
            this.hostRouter.transitionTo('console.fleet-ops.connectivity.telematics.index.details', connection.public_id);
        }
    }

    // Events to keep

    @action addEvent(code) {
        const value = String(code ?? '').trim();
        if (value && !this.filteredEvents.includes(value)) {
            this.filteredEvents = [...this.filteredEvents, value];
        }
    }

    @action removeEvent(index) {
        this.filteredEvents = this.filteredEvents.filter((_, at) => at !== index);
    }

    // Event rules

    @action addRule() {
        this.closeCommand();
        this.ruleDraft = blankRule();
        this.ruleIndex = null;
    }

    @action editRule(row) {
        if (!this.canEdit) {
            return;
        }
        this.closeCommand();
        this.ruleDraft = { ...blankRule(), ...copy(row.rule) };
        this.ruleDraft.matcher = { ...blankRule().matcher, ...(this.ruleDraft.matcher ?? {}) };
        this.ruleDraft.aliases = Array.isArray(this.ruleDraft.aliases) ? this.ruleDraft.aliases : [];
        this.ruleIndex = row.index;
    }

    @action closeRule() {
        this.ruleDraft = null;
        this.ruleIndex = null;
    }

    @action setRuleKey(key) {
        this.ruleDraft = { ...this.ruleDraft, matcher: { ...this.ruleDraft.matcher, key: key || null } };
    }

    @action typeRuleKey(event) {
        this.setRuleKey(event.target.value.trim());
    }

    @action setRuleValue(event) {
        this.ruleDraft = { ...this.ruleDraft, matcher: { ...this.ruleDraft.matcher, value: event.target.value } };
    }

    @action setRuleSeverity(event) {
        this.ruleDraft = { ...this.ruleDraft, severity: event.target.value || null };
    }

    @action addAlias() {
        this.ruleDraft = { ...this.ruleDraft, aliases: [...this.ruleDraft.aliases, { property: null, value: '' }] };
    }

    @action setAlias(index, property, input) {
        const value = input?.target ? input.target.value : input;
        const aliases = this.ruleDraft.aliases.map((alias, at) => (at === index ? { ...alias, [property]: value || (property === 'property' ? null : '') } : alias));
        this.ruleDraft = { ...this.ruleDraft, aliases };
    }

    @action removeAlias(index) {
        this.ruleDraft = { ...this.ruleDraft, aliases: this.ruleDraft.aliases.filter((_, at) => at !== index) };
    }

    @action applyRule() {
        if (!this.ruleCanApply) {
            return;
        }
        const rule = copy(this.ruleDraft);
        rule.aliases = rule.aliases.filter((alias) => alias.property || alias.value);
        this.eventSettings = this.ruleIndex === null ? [...this.eventSettings, rule] : this.eventSettings.map((existing, at) => (at === this.ruleIndex ? rule : existing));
        this.closeRule();
    }

    @action removeRule() {
        if (this.ruleIndex !== null) {
            this.eventSettings = this.eventSettings.filter((_, at) => at !== this.ruleIndex);
        }
        this.closeRule();
    }

    // Commands

    @action addCommand() {
        this.closeRule();
        this.commandDraft = blankCommand();
        this.commandIndex = null;
    }

    @action editCommand(row) {
        if (!this.canEdit) {
            return;
        }
        this.closeRule();
        this.commandDraft = { ...blankCommand(), ...row.command };
        this.commandIndex = row.index;
    }

    @action closeCommand() {
        this.commandDraft = null;
        this.commandIndex = null;
    }

    @action setCommandDevice(device) {
        this.commandDraft = { ...this.commandDraft, device: device ? { id: device.id, name: device.name } : null, device_id: device?.id ?? null };
    }

    @action setCommandText(property, event) {
        this.commandDraft = { ...this.commandDraft, [property]: event.target.value };
    }

    @action toggleCommandAck(value) {
        this.commandDraft = { ...this.commandDraft, wait_ack: Boolean(value) };
    }

    @action applyCommand() {
        if (!this.commandCanApply) {
            return;
        }
        const command = { ...this.commandDraft, name: this.commandDraft.name.trim() };
        this.deviceCommands = this.commandIndex === null ? [...this.deviceCommands, command] : this.deviceCommands.map((existing, at) => (at === this.commandIndex ? command : existing));
        this.closeCommand();
    }

    @action removeCommand() {
        if (this.commandIndex !== null) {
            this.deviceCommands = this.deviceCommands.filter((_, at) => at !== this.commandIndex);
        }
        this.closeCommand();
    }
}
