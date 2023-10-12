import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';

export default class SendCommandComponent extends Component {
    @tracked columnsCommand = [];
    @tracked selected;
    @tracked value;
    @tracked dataPayload = {};
    @tracked anyOfCheck = false;

    constructor() {
        super(...arguments);
        const deviceCommand = this.args.value.device_command;
        if (deviceCommand) {
            this.columnsCommand = deviceCommand;
        }
    }

    @action handlePowerSelect(key) {
        const index = this.dataPayload[key];
        return this.selected.schema.properties[key]['x-view-enum-labels'][index];
    }

    @action handleAnyOfProperty(key, parentKey, value) {
        if (typeof value == 'string' || typeof value == 'number') {
            this.dataPayload[parentKey][key] = parseFloat(value);
        } else {
            this.dataPayload[parentKey][key] = parseFloat(value.target.value);
        }
        console.log(this.dataPayload);
    }

    @action selectProperty(key, element, value) {
        const property = this.selected.schema.properties[key];
        if (property) {
            let data;
            switch (property.type) {
                case 'integer':
                    if (typeof element == 'string') {
                    } else {
                        const indexValue = element.findIndex((item) => item === value);
                        const enumValues = property.enum;
                        data = enumValues[indexValue];
                    }

                    break;
                case 'string':
                    data = value.target.value;
                    break;
                case 'boolean':
                    data = value;
                    break;

                default:
                    if (property.anyOf && property.anyOf.length > 0) {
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
                                        anyOfData[key] = objectProperties[key].default;
                                        break;
                                    case 'integer':
                                        anyOfData[key] = objectProperties[key].minimum;
                                        break;

                                    default:
                                        break;
                                }
                            });
                        }
                        data = anyOfData;
                        this.anyOfCheck = value;
                    }
                    break;
            }

            this.dataPayload[key] = data;
        }
        console.log(this.dataPayload);
        if (typeof this.args.onCommandProperties === 'function') {
            this.args.onCommandProperties(this.dataPayload);
        }
    }

    @action setUpDataPayload() {
        this.dataPayload = {};
        if (this.selected.schema.properties) {
            Object.keys(this.selected.schema.properties).forEach((key) => {
                let value;
                if (this.selected.schema.properties[key] && this.selected.schema.properties[key].default) {
                    value = this.selected.schema.properties[key].default;
                } else if (this.selected.schema.properties[key] && this.selected.schema.properties[key].anyOf) {
                    value = {
                        enable: false,
                    };
                }
                this.dataPayload[key] = value;
            });
            console.log('===', this.dataPayload);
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
        console.log(this.selected);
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
