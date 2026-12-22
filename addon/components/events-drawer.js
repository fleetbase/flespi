import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { isArray } from '@ember/array';
import { later, cancel } from '@ember/runloop';
import { task, timeout } from 'ember-concurrency';
import { format, isValid } from 'date-fns';
import TableCellEventWithSeverityComponent from './table/cell/event-with-severity';

const NAMESPACE = 'flespi/int/v1';
const TAB = 'Flespi Events';
const MARKER = 'flespi-alarm';
export const PAGE_SIZES = [50, 100, 150, 200];

/** A message's readings grouped by the first part of their names: position.speed goes under position. */
export function groupReadings(payload = {}) {
    const groups = new Map();
    for (const key of Object.keys(payload ?? {}).sort()) {
        const value = payload[key];
        if (value !== null && typeof value === 'object') {
            continue;
        }
        const dot = key.indexOf('.');
        const group = dot > 0 ? key.slice(0, dot) : 'message';
        const name = dot > 0 ? key.slice(dot + 1) : key;
        if (!groups.has(group)) {
            groups.set(group, []);
        }
        groups.get(group).push({ key, name, value: typeof value === 'boolean' ? String(value) : value });
    }
    return [...groups.entries()].map(([name, readings]) => ({ name, readings }));
}

function when(value) {
    const date = value ? new Date(value) : null;
    return date && isValid(date) ? format(date, 'dd MMM HH:mm') : '';
}

function toAlarm(event) {
    const latitude = Number(event.latitude);
    const longitude = Number(event.longitude);
    const hasPosition = Number.isFinite(latitude) && Number.isFinite(longitude) && !(latitude === 0 && longitude === 0);

    return {
        ...event,
        id: event.uuid,
        name: event.event || event.code || 'Message',
        vehicleName: event.vehicle?.name ?? '',
        deviceName: event.device?.name ?? event.ident ?? '',
        speedText: event.speed === null || event.speed === undefined || event.speed === '' ? '' : `${Math.round(Number(event.speed))} km/h`,
        time: when(event.occurred_at || event.created_at),
        hasPosition,
        latitude,
        longitude,
        checked: false,
    };
}

/**
 * Fleet-Ops › Map › Scope › Flespi Events: the organization's open flespi alarms, named and ranked by
 * its event rules. Filters sit in the Scope header; an alarm opens in a sheet over the map, can be shown
 * on the map, and one or many are resolved with a note.
 */
export default class EventsDrawerComponent extends Component {
    @service fetch;
    @service notifications;
    @service abilities;
    @service mapDrawer;
    @service mapManager;

    pageSizes = PAGE_SIZES;

    @tracked alarms = [];
    @tracked meta = {};
    @tracked page = 1;
    @tracked limit = 50;
    @tracked query = '';
    @tracked code = null;
    @tracked vehicle = null;
    @tracked createdAt = null;
    @tracked codes = [];
    @tracked vehicles = [];
    @tracked table = null;

    /** The alarm open in the details sheet, and the alarms being resolved. */
    @tracked openAlarm = null;
    @tracked resolving = null;
    @tracked comment = '';

    pinnedAt = null;
    unpinTimer = null;

    columns = [
        {
            label: 'Alarm',
            valuePath: 'name',
            width: '200px',
            cellComponent: TableCellEventWithSeverityComponent,
            onClick: this.viewAlarm,
        },
        { label: 'Vehicle', valuePath: 'vehicleName', width: '150px' },
        { label: 'Device', valuePath: 'deviceName', width: '150px' },
        { label: 'Speed', valuePath: 'speedText', width: '90px' },
        { label: 'State', valuePath: 'state', width: '100px' },
        { label: 'Time', valuePath: 'time', width: '110px' },
        {
            label: '',
            cellComponent: 'table/cell/dropdown',
            ddButtonText: false,
            ddButtonIcon: 'ellipsis-h',
            ddButtonIconPrefix: 'fas',
            ddMenuLabel: 'Alarm actions',
            cellClassNames: 'overflow-visible',
            wrapperClass: 'flex items-center justify-end mx-2',
            renderInPlace: false,
            width: '60px',
            actions: [
                { label: 'View alarm', fn: this.viewAlarm },
                { label: 'Show on map', fn: this.showOnMap, isVisible: (alarm) => alarm.hasPosition },
                { label: 'Resolve…', fn: this.resolveOne, permission: 'fleet-ops update device-event' },
            ],
            sortable: false,
            filterable: false,
            resizable: false,
            searchable: false,
        },
    ];

    constructor() {
        super(...arguments);
        this.load.perform();
        this.loadFilters.perform();
    }

    willDestroy() {
        super.willDestroy(...arguments);
        cancel(this.unpinTimer);
        this.unpin();
    }

    get canResolve() {
        return this.abilities.can('fleet-ops update device-event');
    }

    get selected() {
        return this.alarms.filter((alarm) => alarm.checked);
    }

    get total() {
        return this.meta?.total ?? this.alarms.length;
    }

    /** Sheets go on the canvas: the drawer's blurred panel would hold a fixed sheet inside it. */
    get sheetHost() {
        return document.querySelector('.fb-canvas') ?? document.body;
    }

    get openReadings() {
        return this.openAlarm ? groupReadings(this.openAlarm.payload) : [];
    }

    get openRules() {
        return (this.openAlarm?.rules ?? []).map((rule) => `${rule.matcher?.key} = ${rule.matcher?.value}`);
    }

    get resolveTitle() {
        const count = this.resolving?.length ?? 0;
        return count === 1 ? `Resolve ${this.resolving[0].name}` : `Resolve ${count} alarms`;
    }

    get filterParams() {
        const params = { page: this.page, limit: this.limit };
        if (this.query) {
            params.query = this.query;
        }
        if (this.code) {
            params.code = this.code;
        }
        if (this.vehicle) {
            params.vehicle = this.vehicle.uuid;
        }
        if (this.createdAt) {
            params.created_at = this.createdAt;
        }
        return params;
    }

    @task({ restartable: true }) *load() {
        try {
            const { events, meta } = yield this.fetch.get('events', this.filterParams, { namespace: NAMESPACE });
            this.alarms = isArray(events) ? events.map(toAlarm) : [];
            this.meta = meta ?? {};
            this.mapDrawer.setCount?.(TAB, this.total);
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *loadFilters() {
        try {
            const [codes, vehicles] = yield Promise.all([this.fetch.get('events/codes', {}, { namespace: NAMESPACE }), this.fetch.get('events/vehicle', {}, { namespace: NAMESPACE })]);
            this.codes = isArray(codes) ? codes : [];
            this.vehicles = isArray(vehicles) ? vehicles : [];
        } catch {
            this.codes = [];
            this.vehicles = [];
        }
    }

    @task({ restartable: true }) *search(event) {
        this.query = event.target.value;
        yield timeout(300);
        this.page = 1;
        yield this.load.perform();
    }

    @task *resolve() {
        const events = (this.resolving ?? []).map((alarm) => alarm.uuid);
        try {
            yield this.fetch.post('events/resolve', { events, comment: this.comment.trim() || null }, { namespace: NAMESPACE });
            this.notifications.success(events.length === 1 ? 'Alarm resolved.' : `${events.length} alarms resolved.`);
            if (this.openAlarm && events.includes(this.openAlarm.uuid)) {
                this.closeAlarm();
            }
            this.closeResolve();
            this.load.perform();
            this.loadFilters.perform();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @action setCode(code) {
        this.code = code || null;
        this.page = 1;
        this.load.perform();
    }

    @action setVehicle(vehicle) {
        this.vehicle = vehicle || null;
        this.page = 1;
        this.load.perform();
    }

    @action setCreatedAt({ formattedDate }) {
        const range = isArray(formattedDate) ? formattedDate.filter(Boolean) : formattedDate;
        this.createdAt = isArray(range) ? (range.length ? range.join(',') : null) : range || null;
        this.page = 1;
        this.load.perform();
    }

    @action setLimit(event) {
        this.limit = Number(event.target.value) || 50;
        this.page = 1;
        this.load.perform();
    }

    @action changePage(page) {
        this.page = page;
        this.load.perform();
    }

    @action viewAlarm(alarm) {
        this.openAlarm = alarm;
    }

    @action closeAlarm() {
        this.openAlarm = null;
    }

    @action resolveOne(alarm) {
        this.resolving = [alarm];
        this.comment = '';
    }

    @action resolveSelected() {
        if (this.selected.length) {
            this.resolving = [...this.selected];
            this.comment = '';
        }
    }

    @action closeResolve() {
        this.resolving = null;
        this.comment = '';
    }

    @action setComment(event) {
        this.comment = event.target.value;
    }

    /** Flies to where the alarm happened and pins it there for a minute. */
    @action showOnMap(alarm) {
        if (!alarm?.hasPosition) {
            return;
        }
        this.unpin();
        const options = this.mapManager.pinOptions?.({ waypointLabel: '!', waypointColor: '#dc2626', caption: alarm.name }) ?? { title: alarm.name };
        this.mapManager.addMarker(MARKER, alarm.latitude, alarm.longitude, { ...options, title: alarm.name, zIndexOffset: 1000 });
        this.mapManager.setMarkerCaption?.(MARKER, { title: alarm.name, line: [alarm.vehicleName, alarm.time].filter(Boolean).join(' · '), tone: 'critical' });
        this.mapManager.flyTo(alarm.latitude, alarm.longitude, 16);
        this.pinnedAt = alarm.uuid;
        cancel(this.unpinTimer);
        this.unpinTimer = later(this, this.unpin, 60000);
    }

    unpin() {
        if (this.pinnedAt) {
            this.mapManager.removeMarker?.(MARKER);
            this.pinnedAt = null;
        }
    }
}
