import { MenuItem, ExtensionComponent } from '@fleetbase/ember-core/contracts';

export default {
    setupExtension(app, universe) {
        const menuService = universe.getService('menu');

        // Register settings in fleetops
        menuService.registerMenuItem(
            'engine:fleet-ops',
            new MenuItem({
                title: 'Flespi Config',
                component: new ExtensionComponent('@fleetbase/flespi-engine', 'fleetops-flespi-settings'),
                icon: 'gear',
                slug: 'flespi',
                section: 'settings',
            })
        );

        // Register events to the fleetops scope drawer
        menuService.registerMenuItem(
            'fleet-ops:component:map:drawer',
            new MenuItem({
                title: 'Flespi Events',
                component: new ExtensionComponent('@fleetbase/flespi-engine', 'events-drawer'),
                icon: 'circle-exclamation',
                slug: 'flespi-events',
            })
        );

        // Register device management component to the vehicle panel component registry
        menuService.registerMenuItem(
            'fleet-ops:component:vehicle:details',
            new MenuItem({
                title: 'Flespi Devices',
                route: 'management.vehicles.index.details.virtual',
                component: new ExtensionComponent('@fleetbase/flespi-engine', 'flespi-device-management'),
                icon: 'hard-drive',
                slug: 'flespi-devices',
            })
        );

        // Register Flespi Contextmenus
        universe.whenEngineLoaded('@fleetbase/fleetops-engine', async (fleetopsEngine, universe) => {
            // Load Flespi
            const flespiEngine = await universe.extensionManager.ensureEngineLoaded('@fleetbase/flespi-engine');

            // Lookup the flespi service
            const flespiService = flespiEngine.lookup('service:flespi');

            // Add assign commands to the vehicle contextmenu
            universe.registerMenuItem(
                'fleet-ops:contextmenu:vehicle',
                new MenuItem({
                    title: 'Assign Commands',
                    onClick: async ({ vehicle, layer, contextmenuService }) => {
                        flespiService.assignCommandsToVehicle(vehicle, { layer, contextmenuService });
                    },
                })
            );
        });
    },
};
