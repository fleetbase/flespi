import FlespiDeviceSelectComponent from '../components/flespi-device-select';

export function initialize(owner) {
    const universe = owner.lookup('service:universe');
    if (universe) {
        universe.extensionManager.registerComponentIntoEngine('@fleetbase/fleetops-engine', 'flespi-device-select', FlespiDeviceSelectComponent);
    }
}

export default {
    initialize,
};
