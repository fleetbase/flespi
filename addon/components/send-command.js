import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';

export default class SendCommandComponent extends Component {
    @tracked columnsCommand = [];
    @tracked selected;
    @tracked value;
    @tracked dataPayload = {};
    @tracked xKeyPropertyEnable = false;
    @tracked xKeyPropertyType;

    constructor() {
        super(...arguments);
        const deviceCommand = this.args.value.assignedCommands;
        if (deviceCommand) {
            this.columnsCommand = deviceCommand;
        }
    }

    @action handlePowerSelect(key) {
        let value;
        switch (this.selected.schema.properties[key].type) {
            case 'string':
                value = this.dataPayload[key];
                break;
            case 'integer':
                const index = this.dataPayload[key];
                value = this.selected.schema.properties[key]['x-view-enum-labels'][index];
                break;
            default:
                break;
        }
        return value;
    }

    @action handleAnyOfProperty(key, parentKey, value) {
        if (typeof value == 'string' || typeof value == 'number') {
            this.dataPayload[parentKey][key] = parseFloat(value);
        } else if (typeof value == 'boolean') {
            this.dataPayload[parentKey][key] = value;
        } else {
            this.dataPayload[parentKey][key] = parseFloat(value.target.value);
        }
    }

    @action selectProperty(key, element, value) {
        const property = this.selected.schema.properties[key];
        if (property) {
            let data;
            switch (property.type) {
                case 'integer':
                    if (typeof element == 'string') {
                        data = parseFloat(value.target.value || value);
                    } else {
                        const indexValue = element.findIndex((item) => item === value);
                        const enumValues = property.enum;
                        data = enumValues[indexValue];
                    }

                    break;
                case 'string':
                    if (typeof element == 'string') {
                        data = value.target.value || value;
                    } else {
                        const indexValue = element.findIndex((item) => item === value);
                        const enumValues = property.enum;
                        data = enumValues[indexValue];
                    }
                    break;
                case 'boolean':
                    data = value;
                    break;

                default:
                    switch (property['x-key-property']) {
                        case 'enable':
                            let anyOfData = {};
                            let objectIndex;
                            property.anyOf.map((item, index) => {
                                if (item.properties.enable.default == value) {
                                    objectIndex = index;
                                }
                            });
                            if (objectIndex != undefined) {
                                const objectProperties = property.anyOf[objectIndex].properties;
                                Object.keys(objectProperties).forEach((key) => {
                                    switch (objectProperties[key].type) {
                                        case 'boolean':
                                            anyOfData[key] = objectProperties[key].default || false;
                                            break;
                                        case 'integer':
                                            anyOfData[key] = parseFloat(objectProperties[key].minimum) || 0;
                                            break;

                                        default:
                                            break;
                                    }
                                });
                            }
                            data = anyOfData;
                            this.xKeyPropertyEnable = value;
                            break;
                        case 'type':
                            const typeIndex = property.anyOf.findIndex((item) => item.title == value.title);
                            if (typeIndex != -1) {
                                data = { type: typeIndex };
                                this.xKeyPropertyType = property.anyOf[typeIndex];
                            }
                            break;

                        default:
                            break;
                    }
                    break;
            }

            this.dataPayload[key] = data;
        }
        if (typeof this.args.onCommandProperties === 'function') {
            this.args.onCommandProperties(this.dataPayload);
        }
    }

    @action setUpDataPayload() {
        this.dataPayload = {};
        if (this.selected.schema.properties) {
            Object.keys(this.selected.schema.properties).forEach((key) => {
                let value;
                switch (this.selected.schema.properties[key].type) {
                    case 'boolean':
                        value = this.selected.schema.properties[key].default || false;
                        break;
                    case 'string':
                        value = this.selected.schema.properties[key].default || '';
                        break;
                    case 'integer':
                        if (this.selected.schema.properties[key].minimum != undefined) {
                            value = parseFloat(this.selected.schema.properties[key].minimum);
                        } else if (this.selected.schema.properties[key].default != undefined) {
                            value = parseFloat(this.selected.schema.properties[key].default);
                        } else {
                            value = 0;
                        }
                        break;

                    default:
                        switch (this.selected.schema.properties[key]['x-key-property']) {
                            case 'enable':
                                value = {
                                    enable: false,
                                };
                                break;
                            case 'type':
                                value = {
                                    type: 0,
                                };
                                this.xKeyPropertyType = this.selected.schema.properties[key].anyOf[0];
                                break;

                            default:
                                break;
                        }
                        break;
                }
                this.dataPayload[key] = value;
            });
        }
    }

    @action changed(value) {
        const command = this.findCommand(value);
        if (command) {
            this.selectCommand(command);
        }
    }

    @action selectCommand(command) {
        this.selected = command;
        this.setUpDataPayload();
        if (typeof this.args.onCommandSelected === 'function') {
            this.args.onCommandSelected(command);
        }
    }

    @action listenForInputChanges(element) {
        setInterval(() => {
            const { value } = element;

            if (this.value !== value) {
                this.value = value;
                this.changed(value);
            }
        }, 100);
    }

    @action findCommand(labelCommand) {
        return this.columnsCommand.find(({ label }) => label === labelCommand);
    }
}
