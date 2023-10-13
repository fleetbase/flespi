import Engine from '@ember/engine';
import loadInitializers from 'ember-load-initializers';
import Resolver from 'ember-resolver';
import config from './config/environment';
import services from '@fleetbase/ember-core/exports/services';
import { isArray } from '@ember/array';
import FlespiDeviceManagement from './components/flespi-device-management';

const { modulePrefix } = config;
const externalRoutes = ['console', 'extensions'];

export default class FlespiEngine extends Engine {
    modulePrefix = modulePrefix;
    Resolver = Resolver;
    dependencies = {
        services,
        externalRoutes,
    };
    setupExtension = function (app, engine, universe) {
        // register device management component to the vehicle panel component registry
        universe.registerMenuItem('component:vehicle-panel', 'Flespi', { component: FlespiDeviceManagement, registerComponentToEngine: '@fleetbase/fleetops-engine', icon: 'hard-drive' });

        // when the vehicle contextmenu is created for a vehicle then register device commands
        universe.on('contextmenu:vehicle.created', ({ vehicle, contextmenuItems, layer }, contextmenuService) => {
            // get the flespi service
            const flespiService = engine.lookup('service:flespi');

            // get vehicle devices
            const devices = vehicle.devices;

            if (isArray(devices)) {
                contextmenuItems = [
                    ...contextmenuItems,
                    ...devices.map((device) => {
                        return {
                            text: `Send Command: ${device.device_name}`,
                            callback: () => {
                                return flespiService.sendCommand(device);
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
