import { MenuItem, ExtensionComponent } from '@fleetbase/ember-core/contracts';

const ENGINE = '@fleetbase/flespi-engine';
const VEHICLE_TAB = 'flespi-devices';

export default {
    setupExtension(app, universe) {
        const menuService = universe.getService('menu');

        // Fleet-Ops › Settings › Flespi
        menuService.registerMenuItem(
            'engine:fleet-ops',
            new MenuItem({
                title: 'Flespi',
                component: new ExtensionComponent(ENGINE, 'fleetops-flespi-settings'),
                icon: 'satellite-dish',
                slug: 'flespi',
                section: 'settings',
                permission: 'fleet-ops view telematics-settings',
            })
        );

        // Fleet-Ops › Map › Scope › Flespi Events
        menuService.registerMenuItem(
            'fleet-ops:component:map:drawer',
            new MenuItem({
                title: 'Flespi Events',
                component: new ExtensionComponent(ENGINE, 'events-drawer'),
                icon: 'circle-exclamation',
                slug: 'flespi-events',
                permission: 'fleet-ops list device-event',
            })
        );

        // Fleet-Ops › vehicle sheet › Flespi
        menuService.registerMenuItem(
            'fleet-ops:component:vehicle:details',
            new MenuItem({
                title: 'Flespi',
                route: 'management.vehicles.index.details.virtual',
                component: new ExtensionComponent(ENGINE, 'flespi-device-management'),
                icon: 'satellite-dish',
                slug: VEHICLE_TAB,
                id: VEHICLE_TAB,
                permission: 'fleet-ops list device',
            })
        );

        // Fleet-Ops › device sheet › flespi, on flespi devices only
        const deviceTab = new MenuItem({
            title: 'flespi',
            component: new ExtensionComponent(ENGINE, 'flespi-device-tab'),
            icon: 'satellite-dish',
            slug: 'flespi',
            id: 'flespi',
            permission: 'fleet-ops view device',
        });
        deviceTab.isVisibleFor = (device) => device?.provider === 'flespi';
        menuService.registerMenuItem('fleet-ops:component:device:details', deviceTab);

        // Fleet-Ops › Map › a vehicle's menu: its flespi devices and their commands, in the vehicle's sheet.
        menuService.registerMenuItem(
            'fleet-ops:contextmenu:vehicle',
            new MenuItem({
                title: 'Flespi commands…',
                slug: 'flespi-commands',
                permission: 'fleet-ops list device',
                onClick: ({ vehicle }) => {
                    const vehicleActions = universe.getEngineInstance('@fleetbase/fleetops-engine')?.lookup('service:vehicle-actions');
                    const tab = (vehicleActions?.panelTabs ?? []).find((panelTab) => panelTab.slug === VEHICLE_TAB || panelTab.key === VEHICLE_TAB);
                    return vehicleActions?.panel?.view(vehicle, tab ? { initialTab: tab.key } : {});
                },
            })
        );
    },
};
