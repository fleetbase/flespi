export default function groupProperties(data = {}, baseKey = 'info') {
    const result = { [baseKey]: {} };

    Object.keys(data).forEach((key) => {
        const [group, prop] = key.split('.');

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
