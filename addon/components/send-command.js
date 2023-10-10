import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';

export default class SendCommandComponent extends Component {
    @tracked columnsCommand = [];
    @tracked selected;
    @tracked value;
    @tracked dataPayload = {};

    constructor() {
        super(...arguments);
        const deviceCommand = this.args.value.find((item) => item.hasOwnProperty('device_command'))?.device_command;
        if (deviceCommand) {
            this.columnsCommand = deviceCommand;
        }
    }

    @action selectProperty(key, element, value) {
        const property = this.selected.schema.properties[key];
        if (property) {
            let data;
            switch (property.type) {
                case 'integer':
                    const indexValue = element.findIndex((item) => item === value);
                    const enumValues = property.enum;
                    data = enumValues[indexValue];
                    break;
                case 'string':
                    data = value.target.value;
                    break;
                case 'boolean':
                    data = value;
                    break;

                default:
                    if (property.anyOf) {
                        data = {
                            enable: false,
                        };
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
        if (this.selected.schema.required) {
            this.selected.schema.required.forEach((item) => {
                const data = {};
                data[item] = null;
                this.dataPayload = data;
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
