import { isArray } from '@ember/array';
import { action, get } from '@ember/object';
import { inject as service } from '@ember/service';
import { isBlank } from '@ember/utils';
import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { format } from 'date-fns';

const createFlespiEventObject = (event) => {
    return {
        uuid: event.id,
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



    /**
     * The meta for pagination from response.
     * @tracked
     */
    @tracked meta = {};

    /**
     * The configuration for table columns including details like label, valuePath, and cellComponent,
     * tracked for reactivity.
     * @tracked
     */
    @tracked columns = [
        {
            label: 'Vehicle',
            valuePath: 'device.vehicle.display_name',
            width: '100px',
        },
        {
            label: 'Created',
            valuePath: 'createdAt',
            width: '90px',
            wrapperClass: 'flex items-center justify-end',
        },
        {
            label: '',
            cellComponent: 'table/cell/anchor',
            anchorText: 'Comment',
            anchorClass: 'btn btn-default btn-sm',
            cellClassNames: 'overflow-visible',
            width: '100px',
            onClick: this.comment,
            sortable: false,
            filterable: false,
            resizable: false,
            searchable: false,
        },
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
    ];

    /**
     * Initializes the component with drivers passed in from `this.args` and sets up the live map reference.
     */
    constructor() {
        super(...arguments);
        this.liveMap = this.args.liveMap;
        this.fetchAllEvents();
    }

    @action onPageChange(page) {
        this.page = page;
        this.fetchAllEvents({ page });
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
    @action comment(event) {
        console.log('event', event);
        this.modalsManager.show('modals/comment-form', {
            title: 'Close event',
            acceptButtonIcon: 'save',
            resolvedAt: null,
            comment: null,
            confirm: (modal) => {
                modal.startLoading();
                // get required input
                const comment = modal.getOption('comment');

                // send comment to mark as resolved
                return this.fetch
                    .post('events/resolve', { comment, events: [event.uuid] }, { namespace: 'flespi/int/v1' })
                    .then(() => {
                        this.notifications.success('Events marked as resolved');
                    })
                    .catch((error) => {
                        this.notifications.serverError(error);
                    });
            },
        });
    }
}
