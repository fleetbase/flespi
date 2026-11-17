<p align="center">
    <a href="https://fleetbase.io">
        <img src="https://github.com/fleetbase/flespi-integration/assets/816371/a9881bcf-6a1a-4acc-bf1e-9839bc78fed6" width="320" height="100" alt="Fleetbase Flespi" />
    </a>
</p>

<h1 align="center">Fleetbase Flespi</h1>

<p align="center">
    Flespi universal telematics gateway, parser, and API integration for Fleetbase Fleet-Ops.
</p>

<p align="center">
    <a href="https://github.com/fleetbase/flespi/blob/main/LICENSE.md"><img src="https://img.shields.io/badge/license-AGPL--3.0--or--later-blue.svg" alt="License: AGPL-3.0-or-later" /></a>
    <a href="https://github.com/fleetbase/flespi/actions/workflows/server.yml"><img src="https://github.com/fleetbase/flespi/actions/workflows/server.yml/badge.svg" alt="PHP CI" /></a>
    <a href="https://github.com/fleetbase/flespi/actions/workflows/ember.yml"><img src="https://github.com/fleetbase/flespi/actions/workflows/ember.yml/badge.svg" alt="Ember CI" /></a>
    <a href="https://www.fleetbase.io/docs"><img src="https://img.shields.io/badge/docs-fleetbase-111827.svg" alt="Fleetbase documentation" /></a>
</p>

## Overview

Flespi connects [flespi](https://flespi.com) telematics devices to Fleetbase Fleet-Ops. It lets you register flespi devices against Fleet-Ops vehicles, receives device telemetry through a flespi HTTP stream, keeps vehicle location, heading, altitude, and online state current, records position history and device events, and sends device commands from the Fleet-Ops console.

Flespi ships as both a Laravel package and an Ember engine. The backend package provides the flespi API client, the stream receiver, device, stream, and event endpoints, a Fleet-Ops vehicle device observer, and event notifications. The frontend engine adds a Flespi settings screen, an events drawer, device management, and command actions inside Fleet-Ops.

Flespi v0.2.0 targets Laravel 12 and installs into the Laravel 12 Fleetbase API (fleetbase/fleetbase v0.8.0). Laravel 10 installs stay on the v0.1.16 line. See [RELEASE.md](RELEASE.md) for upgrade notes.

## Contents

- [Features](#features)
- [Architecture](#architecture)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Development](#development)
- [Documentation](#documentation)
- [Contributing](#contributing)
- [Security](#security)
- [License](#license)

## Features

### Device Management

- Create, list, view, update, and delete flespi devices through the flespi gateway API.
- Attach flespi devices to Fleet-Ops vehicles from a Flespi Devices tab on the vehicle details panel.
- Device selection component registered into the Fleet-Ops engine.
- Device message history from flespi.

### Telemetry Streaming

- Primary flespi HTTP stream that pushes device messages to the Fleetbase stream receiver endpoint.
- Devices are assigned to the primary stream when a Fleet-Ops vehicle device with the `flespi` provider is created, and removed when it is deleted.
- The primary stream is created automatically when it does not exist yet.
- Incoming messages update the vehicle device data and online state, the vehicle's location, heading, altitude, and online state, and create Fleet-Ops position records.
- Every message is stored as a Fleet-Ops vehicle device event with its code, reason, ident, protocol, mileage, and state.
- Optional per-company event code filtering, so only selected events are recorded.

### Events and Notifications

- Flespi Events drawer on the Fleet-Ops live map, with filters by event code and vehicle, and bulk resolution.
- Notifications registered with the Fleetbase notification registry for Speed Alarm, Panic Alarm, Harsh Driving Warning, and Position Reported events.
- Notifications are delivered by mail, database, and broadcast channels.

### Device Commands

- Look up the commands supported by a flespi device type.
- Assign commands to devices and to vehicles.
- Send commands to a device from the vehicle panel or the Fleet-Ops vehicle context menu.

### Settings

- Flespi Config page in Fleet-Ops settings for the flespi access token, primary stream name and URL, event settings, filtered events, and device commands.
- Settings are stored per company, so each organization can connect its own flespi account.
- Reset the primary stream URL back to the default Fleetbase receiver endpoint.

## Architecture

Flespi is split into two distributable packages:

| Package | Runtime | Description |
| --- | --- | --- |
| `fleetbase/flespi-integration` | Laravel / PHP | flespi API client and adapters, stream receiver, device, stream, settings, and event controllers, vehicle device observer, and event notifications. |
| `@fleetbase/flespi-engine` | Ember | Fleetbase console engine that extends Fleet-Ops with Flespi settings, the events drawer, device management, and command modals. |

The backend uses Fleet-Ops models (`VehicleDevice`, `VehicleDeviceEvent`, `Vehicle`, `Position`) and has no migrations of its own. Device records are linked to flespi by setting the vehicle device provider to `flespi`.

Backend routes are mounted under the configured Flespi API prefix, which defaults to `flespi`.

| Route group | Authentication | Purpose |
| --- | --- | --- |
| `/flespi/int/v1/streams/receiver` | None (called by flespi) | Receiver endpoint for the flespi HTTP stream. |
| `/flespi/int/v1/settings` | Fleetbase session | Read and save Flespi settings, and reset the primary stream URL. |
| `/flespi/int/v1/devices/*` | Fleetbase session | flespi device CRUD, messages, commands, and sending commands. |
| `/flespi/int/v1/streams/*` | Fleetbase session | Primary stream lookup and stream settings. |
| `/flespi/int/v1/events/*` | Fleetbase session | Device events, filterable codes and vehicles, event properties, and event resolution. |

The Ember engine does not add a top-level console section. It registers its UI into Fleet-Ops: a Flespi Config settings page, a Flespi Events map drawer, a Flespi Devices vehicle details tab, and vehicle context menu items for assigning and sending commands.

## Requirements

- PHP `^8.2`
- Composer
- Fleetbase Core API `fleetbase/core-api` `^2.0`
- Fleetbase Fleet-Ops API `fleetbase/fleetops-api` `^0.7.0`
- Node.js 18 (the version used in CI)
- pnpm
- A flespi account and access token

## Installation

Flespi is a Fleetbase extension that extends Fleet-Ops. Install Fleet-Ops first, then upgrade the API to fleetbase/fleetbase v0.8.0 before installing Flespi v0.2.0.

For package-level installation:

```bash
composer require fleetbase/flespi-integration
```

```bash
pnpm install @fleetbase/flespi-engine
```

After installing, open Fleet-Ops settings, go to Flespi Config, and enter your flespi access token and primary stream settings.

## Configuration

The backend reads the following environment variables through `server/config/flespi.php`:

| Variable | Default | Description |
| --- | --- | --- |
| `FLESPI_BASE_URL` | none | Base URL of the flespi API. Set it to `https://flespi.io`. |
| `FLESPI_ACCESS_TOKEN` | none | Fallback flespi access token. A token saved in Flespi Config for a company takes precedence. |
| `FLESPI_PRIMARY_STREAM` | `Fleetbase` | Name of the flespi stream used to push device messages to Fleetbase. |
| `FLESPI_WEBHOOK_URL` | `<api url>/flespi/int/v1/streams/receiver` | URL the primary stream pushes messages to. Override it when the API is reached through a different public URL. |

The flespi stream receiver must be reachable from flespi, so the API URL used for the stream has to be publicly accessible.

## Development

### Fleetbase workspace linking

When working on Flespi inside a full Fleetbase checkout, use Fleetbase's package linker from the repository root instead of hand-editing `console/package.json`, `api/composer.json`, or `console/pnpm-workspace.yaml`.

Install the linker once from the Fleetbase repository root:

```bash
npm link
```

Enable Flespi as a local development package:

```bash
flb-package-linker enable flespi
flb-package-linker install flespi
```

Use `--install` to let the linker run the required package-manager commands immediately:

```bash
flb-package-linker enable flespi --install
```

Check link state with:

```bash
flb-package-linker status
flb-package-linker doctor
```

See the [Fleetbase development setup guide](https://www.fleetbase.io/docs/platform/quickstart/development-setup) for Docker mounts, local Ember dev server setup, package-linker details, and unlink/reset commands. Fleetbase runs Laravel Octane, so reload the API worker after PHP changes:

```bash
docker compose exec application php artisan octane:reload
```

### Package-level development

Install dependencies:

```bash
composer install
pnpm install
```

Run the Ember engine locally:

```bash
pnpm start
```

Frontend checks:

```bash
pnpm lint
pnpm lint:fix
pnpm test
pnpm test:ember
pnpm test:ember-compatibility
pnpm build
```

Backend checks:

```bash
composer lint
composer test:lint
composer test:types
composer test:unit
composer test
```

`composer lint` applies PHP CS Fixer changes, while `composer test:lint` only reports them. `composer test` runs the lint check, PHPStan, and Pest in sequence.

## Documentation

- [Fleetbase documentation](https://www.fleetbase.io/docs)
- [Fleetbase development setup](https://www.fleetbase.io/docs/platform/quickstart/development-setup)
- [flespi knowledge base](https://flespi.com/kb)
- [Release notes](RELEASE.md)

## Contributing

Contributions are welcome. Please read the [contributing guide](CONTRIBUTING.md) before opening a pull request.

For local changes, keep frontend and backend checks focused on the area you touched and include relevant test output in your pull request.

## Security

Please do not report security issues in public GitHub issues. Contact Fleetbase at [hello@fleetbase.io](mailto:hello@fleetbase.io) with details so the team can coordinate a responsible fix.

## License

Fleetbase Flespi is open-source software licensed under the [AGPL-3.0-or-later](LICENSE.md).
