> v0.3.0 ~ "Flespi in the window UI, on Fleet-Ops' own devices and flespi connection"

---
## New

### Fleet-Ops' devices and flespi connection
- **Your flespi account is a Fleet-Ops flespi connection** (Fleet-Ops › Connectivity › Telematics), chosen under **Settings › Flespi**. The extension takes its token from that connection, and new flespi devices are linked to it.
- **Flespi uses Fleet-Ops' devices and device events.** Device messages, alarms, the stream and notifications read and write Fleet-Ops' `devices` and `device_events`, instead of the old `vehicle_devices` tables.
- **A keyed stream.** The stream URL carries a key for your organization; the receiver drops messages without it. **Reset** points the stream at the receiver with the key, and Settings shows whether the stream was found and whether its URL has the key.

### On the window UI
- **Settings › Flespi** is a settings page saved and discarded from the console's settings bar. Event rules and commands are edited in sheets.
- **Flespi Events on the live map**: filters sit in the Scope header, an alarm opens in a sheet and can be pinned on the map, and one or many alarms are resolved with a note. Paging sits in a footer under the table.
- **A Flespi tab on the vehicle sheet** lists the vehicle's flespi devices. A device opens in a sheet with its commands (sent after a confirm), its latest readings and Remove; a device from the flespi account is added from its own sheet.
- **A flespi tab on Fleet-Ops' device sheet** with the device's commands and latest readings, shown only for flespi devices.
- **Flespi commands…** in the vehicle's map menu opens the vehicle's Flespi tab.
- Dispatchers see the commands set up in Settings › Flespi without the settings permission (`devices/configured-commands`).

---
## Fixed

- Removing a device from the stream works again, and assigning a device no longer fails when the stream cannot be created.
- The vehicle commands menu works again: it listened for an event Fleet-Ops never sends.
- Discard on Settings › Flespi also resets the connection picked.

---
## Security

- The settings endpoint no longer returns the flespi token, only whether one is set and its last four characters.
- Alarm endpoints are scoped to the signed-in organization, and every endpoint and screen is guarded by Fleet-Ops' telematics-settings, device and device-event permissions.

---
## Upgrading

- **Requires Fleetbase v0.10.0 or later** (console 0.10, `fleetbase/core-api` ^2.1, `@fleetbase/ember-core` and `@fleetbase/ember-ui` ^0.5.0) **with Fleet-Ops 0.8.0** (its window UI).
- **The flespi token.** A token saved by an earlier version keeps working until you press **Move token** in Settings › Flespi, which turns it into a Fleet-Ops flespi connection. Do it once after upgrading.
- **Press Reset** in Settings › Flespi so the stream URL carries your organization's key.
- **Removed:** the modals, the duplicate `flespi-settings` component and the vehicle-commands initializer. Fleet-Ops renders modals in the console, where this engine's components could not render; their screens are now sheets and tabs.
- No migrations. Update from the Extensions page, or with `flb update`.

---
## Need help?
- [GitHub Discussions](https://github.com/fleetbase/fleetbase/discussions)
- [Discord](https://discord.gg/HnTqQ6zAVn)
---
