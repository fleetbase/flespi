import { get } from '@ember/object';
import { isArray } from '@ember/array';

export const flespiDeviceFields = {
    'backup.battery.level': {
        name: 'Backup Battery Level',
        description: 'The level of the backup battery, usually expressed as a percentage (0-100%).',
    },
    'channel.id': {
        name: 'Channel ID',
        description: 'A unique identifier for the communication channel through which the message is sent.',
    },
    'device.self.name': {
        name: 'Device Name',
        description: 'The name of the telematics device.',
    },
    din: {
        name: 'Digital Input Status',
        description: 'Digital Input status, used for various vehicle statuses like door open/close.',
    },
    dout: {
        name: 'Digital Output Status',
        description: 'Digital Output status, similar to Digital Input but for outputs.',
    },
    'engine.ignition.status': {
        name: 'Engine Ignition Status',
        description: 'Indicates whether the engine is on or off.',
    },
    'gsm.cellid': {
        name: 'GSM Cell ID',
        description: 'The cell ID of the GSM network the device is connected to.',
    },
    'gsm.lac': {
        name: 'GSM Location Area Code',
        description: 'Location Area Code for the GSM network.',
    },
    'gsm.mcc': {
        name: 'Mobile Country Code',
        description: 'Mobile Country Code for the GSM network.',
    },
    'gsm.mnc': {
        name: 'Mobile Network Code',
        description: 'Mobile Network Code for the GSM network.',
    },
    ident: {
        name: 'Device Identifier',
        description: 'A unique identifier for the device, often the IMEI number.',
    },
    'message.buffered.status': {
        name: 'Message Buffered Status',
        description: 'Indicates whether the message is buffered (stored temporarily before being sent).',
    },
    'movement.status': {
        name: 'Movement Status',
        description: 'Indicates whether the vehicle is moving or stationary.',
    },
    peer: {
        name: 'Peer Address',
        description: 'The IP address and port of the peer device to which the message is being sent.',
    },
    'position.hdop': {
        name: 'Horizontal Dilution of Precision',
        description: 'A measure of GPS accuracy.',
    },
    'protocol.id': {
        name: 'Protocol ID',
        description: 'The ID of the protocol being used for communication.',
    },
    'protocol.version': {
        name: 'Protocol Version',
        description: 'The version of the protocol being used.',
    },
    'record.seqnum': {
        name: 'Record Sequence Number',
        description: 'The sequence number of the record, used for ordering or identifying messages.',
    },
    'report.code': {
        name: 'Report Code',
        description: 'The code for the type of report being sent.',
    },
    'report.reason': {
        name: 'Report Reason',
        description: 'The reason code for the report, often an integer.',
    },
    'server.timestamp': {
        name: 'Server Timestamp',
        description: "The timestamp from the server's perspective, often in Unix time format.",
    },
    timestamp: {
        name: 'Device Timestamp',
        description: "The timestamp from the device's perspective, often in Unix time format.",
    },
    'timestamp.key': {
        name: 'Timestamp Key',
        description: 'A key that may combine the timestamp and sequence number for unique identification.',
    },
    'vehicle.mileage': {
        name: 'Vehicle Mileage',
        description: 'The current mileage of the vehicle, often in kilometers or miles.',
    },
    'vehicle.state': {
        name: 'Vehicle State',
        description: 'The current state of the vehicle.',
    },
};

export const flespiDeviceTypeFields = {
    2257: [
        'backup.battery.level',
        'channel.id',
        'device.self.name',
        'din',
        'dout',
        'engine.ignition.status',
        'gsm.cellid',
        'gsm.lac',
        'gsm.mcc',
        'gsm.mnc',
        'ident',
        'message.buffered.status',
        'movement.status',
        'peer',
        'position.hdop',
        'protocol.id',
        'protocol.version',
        'record.seqnum',
        'report.code',
        'report.reason',
        'server.timestamp',
        'timestamp',
        'timestamp.key',
        'vehicle.mileage',
        'vehicle.state',
    ],
};

export default function getFlespiDeviceFields(typeId) {
    const fields = get(flespiDeviceTypeFields, typeId.toString());
    const fieldsObject = {};

    if (Array.isArray(fields)) {
        fields.forEach((property) => {
            if (typeof flespiDeviceFields[property] !== undefined) {
                fieldsObject[property] = flespiDeviceFields[property];
            }
        });
    }

    return fieldsObject;
}
