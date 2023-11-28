import { isArray } from '@ember/array';
import { action, get } from '@ember/object';
import { inject as service } from '@ember/service';
import { classify } from '@ember/string';
import { isBlank } from '@ember/utils';
import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { format } from 'date-fns';

const createFlespiEventObject = (event) => {
    return {
        uuid: event.id,
        name: event.payload['report.code'],
        device_name: event.payload['device.name'],
        speed: event.payload['position.speed'],
        timestamp: format(new Date(event.created_at), 'yyyy-MM-dd HH:mm'),
        ...event,
    };
};

/**
 * Represents a live map drawer event listing component.
 * This component is responsible for displaying and interacting with a list of drivers on a live map.
 *
 * @extends Component
 */
export default class EventsDrawerComponent extends Component {
    /**
     * Fetch wrapper service
     *
     * @service
     * @memberof EventsDrawerComponent
     */
    @service fetch;

    /**
     * Modals manager service
     *
     * @service
     * @memberof EventsDrawerComponent
     */
    @service modalsManager;

    /**
     * Notifications service
     *
     * @service
     * @memberof EventsDrawerComponent
     */
    @service notifications;

    /**
     * The list of drivers to display, tracked for reactivity.
     * @tracked
     */
    @tracked events = [];

    /**
     * The internal list of drivers used for searching, tracked for reactivity.
     * @tracked
     */
    @tracked _events = [];

    /**
     * The current search query, tracked for reactivity.
     * @tracked
     */
    @tracked query = '';

    /**
     * The table component reference, tracked for reactivity.
     * @tracked
     */
    @tracked table = null;

    /**
     * The pagination page.
     * @tracked
     */
    @tracked page = 1;

    @tracked limit = 50;

    /**
     * The meta for pagination from response.
     * @tracked
     */
    @tracked meta = {};

    /**
     * Event codes to filter by.
     * @tracked
     */
    @tracked filterableCodes = [];
    @tracked filterParams = {};
    @tracked filterCode;
    @tracked filterVehicle;
    @tracked filterCreatedAt;

    /**
     * The configuration for table columns including details like label, valuePath, and cellComponent,
     * tracked for reactivity.
     * @tracked
     */
    @tracked columns = [
        {
            label: 'Event',
            valuePath: 'config.alias',
            width: '100px',
            cellComponent: 'table/cell/anchor',
            onClick: this.viewEventDetails,
        },
        {
            label: 'Event Code',
            valuePath: 'code',
            width: '60px',
            cellComponent: 'table/cell/anchor',
            onClick: this.viewEventDetails,
        },
        {
            label: 'Vehicle',
            valuePath: 'device.vehicle.display_name',
            width: '100px',
        },
        {
            label: 'Timestamp',
            valuePath: 'timestamp',
            width: '90px',
            wrapperClass: 'flex items-center justify-end',
        },
        {
            label: 'Speed',
            valuePath: 'speed',
            width: '80px',
        },
        {
            label: 'State',
            valuePath: 'state',
            width: '80px',
        },
        {
            label: 'Severity',
            valuePath: 'config.severity',
            width: '80px',
        },
        {
            label: '',
            cellComponent: 'table/cell/dropdown',
            ddButtonText: false,
            ddButtonIcon: 'ellipsis-h',
            ddButtonIconPrefix: 'fas',
            ddMenuLabel: 'Event Actions',
            cellClassNames: 'overflow-visible',
            wrapperClass: 'flex items-center justify-end mx-2',
            width: '10%',
            actions: [
                {
                    label: 'Resolve event...',
                    fn: this.resolveEvents,
                },
                {
                    label: 'View event details...',
                    fn: this.viewEventDetails,
                },
                {
                    label: 'Locate event...',
                    fn: this.locateEvent,
                },
            ],
            sortable: false,
            filterable: false,
            resizable: false,
            searchable: false,
        },
    ];

    /**
     * Initializes the component with drivers passed in from `this.args` and sets up the live map reference.
     */
    constructor() {
        super(...arguments);
        this.liveMap = this.args.liveMap;
        this.fetchAllEvents();
        this.fetchEventCodes();
    }

    /**
     * Handle page change event.
     *
     * @param {Number} page
     * @memberof EventsDrawerComponent
     */
    @action onPageChange(page) {
        this.page = page;
        this.fetchAllEvents({ page, ...this.getFilterParams() });
    }

    /**
     * Handle change event.
     *
     * @param {Number} limit
     */
    @action onLimitChange(limit) {
        this.limit = limit;
        this.fetchAllEvents({ limit, page: 1, ...this.getFilterParams() });
    }

    @action onFilterChange(param, value) {
        // set tracked param
        const trackedParamName = `filter${classify(param)}`;
        this[trackedParamName] = value;

        // Update filter params object
        const filterParams = {
            ...this.filterParams,
            [param]: value,
        };

        // Filter empty/null values from params
        Object.keys(filterParams).forEach((key) => {
            if (isBlank(filterParams[key])) {
                delete filterParams[key];
            }
        });

        // Refetch
        this.filterParams = filterParams;
        this.fetchAllEvents(filterParams);
    }

    getFilterParams() {
        const filterParams = this.filterParams;

        // Filter empty/null values from params
        Object.keys(filterParams).forEach((key) => {
            if (isBlank(filterParams[key])) {
                delete filterParams[key];
            }
        });

        return filterParams;
    }

    @action setVehicleFilter(vehicle) {
        this.filterVehicle = vehicle;

        if (!vehicle) {
            this.onFilterChange('vehicle', null);
        }
    }

    @action setCreatedAtFilter({ formattedDate }) {
        this.onFilterChange('created_at', formattedDate);
    }

    /**
     * Fetch all flespi device events
     *
     * @param {Object} [params={}]
     * @return {Promise}
     * @memberof EventsDrawerComponent
     */
    fetchAllEvents(params = {}) {
        return this.fetch.get('events', params, { namespace: 'flespi/int/v1' }).then(this.setEvents.bind(this));
    }

    fetchEventCodes() {
        return this.fetch.get('events/codes', {}, { namespace: 'flespi/int/v1' }).then((codes) => {
            this.filterableCodes = codes;
        });
    }

    /**
     * Set the events to the tracked properties.
     *
     * @param {Array} [events=[]]
     * @return {Array}
     * @memberof EventsDrawerComponent
     */
    setEvents({ vehicle_device_events, meta }) {
        this.meta = meta;

        if (isArray(vehicle_device_events)) {
            const eventsObjects = vehicle_device_events.map(createFlespiEventObject);

            this.events = eventsObjects;
            this._events = eventsObjects;
        }

        return vehicle_device_events;
    }

    /**
     * Filters the drivers list based on a query.
     *
     * @param {string} query - The query string to filter the drivers list.
     */
    search(query) {
        if (typeof query !== 'string' && !isBlank(query)) {
            return;
        }

        this.events = [
            ...this._events.filter((event) => {
                const searchString = `${get(event, 'name')} ${get(event, 'device.device_name')} ${get(event, 'device.vehicle.display_name')} ${get(event, 'ident')}`;
                return typeof searchString === 'string' && searchString.toLowerCase().includes(query.toLowerCase());
            }),
        ];
    }

    /**
     * Action to perform a search based on the input event's value.
     *
     * @param {Event} event - The input event containing the search value.
     */
    @action performSearch({ target: { value } }) {
        this.search(value);
    }

    /**
     * Action to perform a comment based on the input event's value.
     *
     * @param {Event} event - The input event containing the comment value.
     */
    @action resolveEvents(event) {
        let events = [];

        if (isArray(event)) {
            events = event.map(({ uuid }) => uuid);
        } else {
            events = [event.uuid];
        }

        this.modalsManager.show('modals/comment-form', {
            title: 'Close Events',
            acceptButtonText: 'Close Events',
            acceptButtonIcon: 'check',
            comment: null,
            confirm: (modal) => {
                modal.startLoading();
                // get required input
                const comment = modal.getOption('comment');

                // send comment to mark as resolved
                return this.fetch
                    .post('events/resolve', { comment, events }, { namespace: 'flespi/int/v1' })
                    .then(() => {
                        this.notifications.success('Events resolved and closed.');
                        this.fetchAllEvents({ page: 1 });
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }

    /**
     * Action to perform a comment based on the input event's value.
     *
     * @param {Event} event - The input event containing the detail value.
     */
    @action viewEventDetails(event) {
        this.modalsManager.show('modals/event-detail', {
            title: 'Event detail',
            hideDeclineButton: true,
            acceptButtonText: 'Done',
            acceptButtonIcon: 'check',
            event,
        });
    }

    @action locateEvent(event) {
        const { leafletMap } = this.liveMap;
        const coordinates = event.location.coordinates.reverse();
        const icon = L.divIcon({ className: 'flespi-event-marker', iconSize: [18, 18] });
        const marker = L.marker(coordinates, { title: event.code, icon });
        // add marker to map
        marker.addTo(leafletMap);
        // bind tooltop to marker
        marker.bindTooltip(event.code).openTooltip();
        // fly to the event position
        leafletMap.flyTo(coordinates);
    }
}
