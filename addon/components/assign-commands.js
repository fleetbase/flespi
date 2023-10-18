import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';

export default class AssignCommandsComponent extends Component {
    @service fetch;
    @service universe;
    @tracked columnsCommand = [];
    @tracked selectedCommands = [];

    @tracked device = this.args.device;

    constructor() {
        super(...arguments);
        this.injectFlespiService();
        this.setupComponent();
    }

    injectFlespiService() {
        this.flespi = this.universe.getServiceFromEngine('@fleetbase/flespi-engine', 'flespi');
    }

    @action async setupComponent() {
        const commands = this.device.meta.commands;
        if (commands) {
            this.columnsCommand = commands;
        } else {
            this.columnsCommand = await this.flespi.getAllDeviceCommands(this.device.device_type);
            this.setCommands(this.columnsCommand);
        }

        const deviceCommand = this.device.meta.assignedCommands;
        if (deviceCommand) {
            this.selectedCommands = deviceCommand;
            this.selectedCommands.forEach((element) => {
                const index = this.columnsCommand.findIndex((column) => column.name === element.name);

                if (index !== -1) {
                    this.columnsCommand[index].value = true;
                }
            });
        }
    }

    @action selectColumn(column) {
        if (column) {
            column.value = !column.value;
            if (typeof this.args.onSelected === 'function') {
                this.args.onSelected(column);
            }
        }
    }

    @action setCommands(commands) {
        if (typeof this.args.setCommands === 'function') {
            this.args.setCommands(commands);
        }
    }
}
