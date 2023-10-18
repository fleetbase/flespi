import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { isArray } from '@ember/array';
import { action } from '@ember/object';

export default class ModalsCommandFormComponent extends Component {
    @tracked device;
    @tracked command;
    @tracked required = [];
    @tracked commandProperties = {};

    constructor() {
        super(...arguments);
        this.applyModalOptions();
    }

    @action setValue(property, value) {
        this.updateCommandProperty(property.key, value);

        if (typeof this.args.onChange === 'function') {
            onChange(this.commandProperties);
        }

        if (typeof this.args.options === 'object' && typeof this.args.options.onCommandPropertiesUpdated === 'function') {
            this.args.options.onCommandPropertiesUpdated(this.commandProperties);
        }
    }

    updateCommandProperty(key, value) {
        const _commandProperties = { ...this.commandProperties };

        // set the value
        _commandProperties[key] = value;

        // replace old command properties with new object
        this.commandProperties = _commandProperties;
    }

    applyModalOptions() {
        const options = this.args.options;

        this.device = options.device;
        this.command = options.command;
        this.required = options.command.schema.required ?? [];

        // generate form using `schema.properties`
        this.generateForm(options.command.schema.properties);
    }

    generateForm(properties = {}) {
        const keys = Object.keys(properties);
        const form = [];
        
        for (let i = 0; i < keys.length; i++) {
            const key = keys.objectAt(i);
            const property = properties[key];

            // set the input key
            property.key = key;
            form.pushObject(property);
        }

        this.form = form;
    }
}
