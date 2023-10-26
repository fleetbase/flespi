import getWithDefault from '@fleetbase/ember-core/utils/get-with-default';

export default function groupProperties(data = {}, options = {}) {
    const baseKey = getWithDefault(options, 'baseKey', 'info');
    const excludeGroups = getWithDefault(options, 'excludeGroups', []);
    const excludeProperties = getWithDefault(options, 'excludeProperties', []);
    const result = { [baseKey]: {} };

    Object.keys(data).forEach((key) => {
        const [group, prop] = key.split('.');

        if (excludeGroups.includes(group) || excludeProperties.includes(prop)) {
            return;
        }

        if (prop) {
            // If the key has a prefix, add it to the corresponding group
            result[group] = result[group] || {};
            result[group][prop] = data[key];
        } else {
            // If the key has no prefix, add it to the 'info' group
            result[baseKey][key] = data[key];
        }
    });

    return result;
}
