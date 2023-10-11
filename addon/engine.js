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

        // register context menu item to assign command
        universe.registerMenuItem('contextmenu:vehicle', 'Assign Commands', {
            onClick: (vehicle) => {
                // assign commands code
            },
        });
        
        // register context menu item to send command
        universe.registerMenuItem('contextmenu:vehicle', 'Send Command', {
            onClick: (vehicle) => {
                // send command code
            },
        });
    };
}

loadInitializers(FlespiEngine, modulePrefix);
