import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { isArray } from '@ember/array';
import { isBlank } from '@ember/utils';
import { action } from '@ember/object';
import { equal } from '@ember/object/computed';

export default class RenderCommandFormInputComponent extends Component {
    @tracked component;
    @tracked options = [];
    @tracked inputType = 'text';
    @tracked value;

    // computed properties
    @equal('component', 'select') isSelect;
    @equal('component', 'input') isInput;
    @equal('component', 'toggle') isToggle;
    @equal('component', 'recursive') isRecursive;

    constructor() {
        super(...arguments);
        this.setupInputComponent(this.args.property);
    }

    @action onChange(value) {
        const { onChange, property } = this.args;

        // Cast value using property
        value = this.castValue(value);

        // Set value
        this.value = value;

        if (typeof onChange === 'function') {
            onChange(property, value);
        }
    }

    @action onInputChange(event) {
        const { target: { value } } = event;

        if (value) {
            this.onChange(value);
        }
    }

    castValue(value) {
        const { property } = this.args;
        const { type } = property;

        switch (type) {
            case 'integer':
                value = parseInt(value);
                break;
        }

        return value;
    }

    setupInputComponent(property) {
        // Setup `enum` type
        if (isArray(property.enum)) {
            this.component = 'select';
            this.createInputOptions(property);
            return;
        }

        // Setup `input` type `text`
        if (property.type === 'string') {
            this.component = 'input';
            this.inputType = 'text';
            return;
        }

        // Setup type `integet`
        if (property.type === 'integer') {
            this.component = 'input';
            this.inputType = 'number';
            return;
        }

        // Setup `boolean
        if (property.type === 'boolean') {
            this.component = 'toggle';
            return;
        }

        // Setup `anyOf`
        if (isArray(property.anyOf)) {
            this.component = 'recursive';
            return;
        }
    }

    createInputOptions(property) {
        // if enum options cast to string
        if (isArray(property.enum)) {
            this.options = property.enum.map((value) => value.toString());
        }
    }
}
