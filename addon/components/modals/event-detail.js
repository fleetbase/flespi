import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import groupProperties from '../../utils/group-properties';

export default class ModalsEventDetailComponent extends Component {
    @tracked eventPayload = {};

    constructor(owner, { options }) {
        super(...arguments);
        
        this.eventPayload = groupProperties(options.event.payload);
    }
}
