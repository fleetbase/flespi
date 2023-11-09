import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action, get } from '@ember/object';
import { isArray } from '@ember/array';
import { isBlank } from '@ember/utils';
import { format } from 'date-fns';

const createFlespiEventObject = (event) => {
    return {
        name: event.payload['report.code'],
        device_name: event.payload['device.name'],
        createdAt: format(new Date(event.created_at), 'PPP p'),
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
     * The configuration for table columns including details like label, valuePath, and cellComponent,
     * tracked for reactivity.
     * @tracked
     */
    @tracked columns = [
        {
            label: 'Event Code',
            valuePath: 'code',
            width: '60px',
        },
        {
            label: 'Device',
            valuePath: 'device.device_name',
            width: '80px',
        },
        {
            label: 'Vehicle',
            valuePath: 'device.vehicle.display_name',
            width: '100px',
        },
        {
            label: 'Location',
            valuePath: 'location',
            cellComponent: 'table/cell/point',
            width: '100px',
        },
        {
            label: 'State',
            valuePath: 'state',
            width: '80px',
        },
        {
            label: 'Mileage',
            valuePath: 'mileage',
            width: '80px',
        },
        {
            label: 'Created',
            valuePath: 'createdAt',
            width: '90px',
            wrapperClass: 'flex items-center justify-end',
        },
    ];

    /**
     * Initializes the component with drivers passed in from `this.args` and sets up the live map reference.
     */
    constructor() {
        super(...arguments);
        this.liveMap = this.args.liveMap;
        this.fetchAllEvents();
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

    /**
     * Set the events to the tracked properties.
     *
     * @param {Array} [events=[]]
     * @return {Array}
     * @memberof EventsDrawerComponent
     */
    setEvents(events = []) {
        if (isArray(events)) {
            const eventsObjects = events.map(createFlespiEventObject);

            this.events = eventsObjects;
            this._events = eventsObjects;
        }

        return events;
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
}
