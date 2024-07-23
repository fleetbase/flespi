import Engine from '@ember/engine';
import loadInitializers from 'ember-load-initializers';
import Resolver from 'ember-resolver';
import config from './config/environment';
import services from '@fleetbase/ember-core/exports/services';
import { isArray } from '@ember/array';
import FlespiDeviceManagement from './components/flespi-device-management';
// import FlespiSettings from './components/flespi-settings';
import FleetopsFlespiSettingsComponent from './components/fleetops-flespi-settings';
import EventsDrawerComponent from './components/events-drawer';
import getVehicleCommands from './utils/get-vehicle-commands';

const { modulePrefix } = config;
const externalRoutes = ['console', 'extensions'];

export default class FlespiEngine extends Engine {
    modulePrefix = modulePrefix;
    Resolver = Resolver;
    dependencies = {
        services,
        externalRoutes,
    };
    engineDependencies = ['@fleetbase/fleetops-engine'];
    setupExtension = function (app, engine, universe) {
        // register settings in fleetops
        universe.registerMenuItem('engine:fleet-ops', 'Flespi Config', {
            component: FleetopsFlespiSettingsComponent,
            registerComponentToEngine: '@fleetbase/fleetops-engine',
            icon: 'gear',
            slug: 'settings',
            section: 'settings',
        });

        // register events to the fleetops scope drawer
        universe.registerMenuItem('fleet-ops:component:live-map-drawer', 'Events', {
            component: EventsDrawerComponent,
            registerComponentToEngine: '@fleetbase/fleetops-engine',
            icon: 'circle-exclamation',
            slug: 'flespi-events',
        });

        // register device management component to the vehicle panel component registry
        universe.registerMenuItem('fleet-ops:component:vehicle-panel', 'Devices', {
            component: FlespiDeviceManagement,
            registerComponentToEngine: '@fleetbase/fleetops-engine',
            icon: 'hard-drive',
            slug: 'flespi-devices',
        });

        // Lookup the flespi service
        const flespiService = engine.lookup('service:flespi');

        // Add admin settings for setting stream url
        // universe.registerAdminMenuItem('Flespi Config', { icon: 'hard-drive', component: FlespiSettings });

        // Add assign commands to the vehicle contextmenu
        universe.registerMenuItem('fleet-ops:contextmenu:vehicle', 'Assign Commands', {
            onClick: async ({ vehicle, layer, contextmenuService }) => {
                flespiService.assignCommandsToVehicle(vehicle, { layer, contextmenuService });
            },
        });

        // when the vehicle contextmenu is created for a vehicle then register device commands
        universe.on('fleet-ops:contextmenu:vehicle.created', ({ vehicle, contextmenuItems, layer }, contextmenuService) => {
            // get all commands for vehicle
            const commands = getVehicleCommands(vehicle);

            // insert commands to context menu
            if (isArray(commands)) {
                contextmenuItems = [
                    ...contextmenuItems,
                    ...commands.map((command) => {
                        return {
                            text: `${command.device.device_name}: ${command.name}`,
                            callback: () => {
                                return flespiService.sendCommandFromDevice(command.device, command);
                            },
                        };
                    }),
                ];

                // rebind menu items to layer
                contextmenuService.rebindContextMenu(layer, contextmenuItems);
            }
        });
    };
}

loadInitializers(FlespiEngine, modulePrefix);
