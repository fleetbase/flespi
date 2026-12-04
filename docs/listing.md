Flespi connects [flespi](https://flespi.com) telematics devices to Fleetbase Fleet-Ops. You register flespi devices against Fleet-Ops vehicles, and their telemetry arrives through a flespi HTTP stream that Fleetbase sets up for you.

## What it does

- **Devices.** Create, view, update and delete flespi devices, and attach them to vehicles from a Flespi Devices tab on the vehicle panel. Message history is read from flespi.
- **Telemetry.** Device messages update the vehicle's location, heading, altitude and online state, and are stored as Fleet-Ops positions and device events. You can choose which event codes are recorded.
- **Events and notifications.** A Flespi Events drawer on the live map filters by event code and vehicle and resolves events in bulk. Speed, panic, harsh driving and position events can notify by mail, in the console and over the socket.
- **Commands.** Look up the commands a device type supports, assign them to devices and vehicles, and send them from the vehicle panel or the vehicle context menu.
- **Settings per organization.** Each organization connects its own flespi account: access token, stream name and URL, event settings and commands.

## What you need

A flespi account and an access token. flespi must be able to reach your Fleetbase API over the internet, because the stream pushes device messages to it.
