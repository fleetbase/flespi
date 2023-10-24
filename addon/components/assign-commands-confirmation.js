import Component from '@glimmer/component';
import { action } from '@ember/object';

export default class AssignCommandsConfirmationComponent extends Component {
    @action
    confirmAssign() {
        // Handle the confirmation logic here, such as assigning commands to the vehicle.
        this.args.onConfirm();
    }

    @action
    cancelAssign() {
        // Handle the cancellation logic here, if needed.
        this.args.onCancel();
    }
}
