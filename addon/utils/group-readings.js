/** A message's readings grouped by the first part of their names: position.speed goes under position. */
export default function groupReadings(payload = {}) {
    const groups = new Map();
    for (const key of Object.keys(payload ?? {}).sort()) {
        const value = payload[key];
        if (value !== null && typeof value === 'object') {
            continue;
        }
        const dot = key.indexOf('.');
        const group = dot > 0 ? key.slice(0, dot) : 'message';
        const name = dot > 0 ? key.slice(dot + 1) : key;
        if (!groups.has(group)) {
            groups.set(group, []);
        }
        groups.get(group).push({ key, name, value: typeof value === 'boolean' ? String(value) : value });
    }
    return [...groups.entries()].map(([name, readings]) => ({ name, readings }));
}
