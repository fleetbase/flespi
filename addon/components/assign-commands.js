import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';

export default class AssignCommandsComponent extends Component {
    @service fetch;
    @tracked columnsCommand = [];
    @tracked selectedCommands = [];

    @tracked device = this.args.device;
    @tracked isLoading = true;

    constructor() {
        super(...arguments);
        this.fetchData();
    }

    @action async fetchData() {
        const commands = this.device.meta.find((item) => item.hasOwnProperty('commands'))?.commands;
        if (commands) {
            this.columnsCommand = commands;
        } else {
            try {
                const data = await this.fetch.get(
                    'devices/commands/all',
                    { device_type: this.device.device_type },
                    {
                        namespace: 'flespi/int/v1',
                    }
                );

                this.columnsCommand = data.result[0].commands;
                this.columnsCommand.forEach((item) => {
                    item['value'] = false;
                });

                this.setCommands(this.columnsCommand);
            } catch (error) {
                console.error('Error fetching data:', error);
            } finally {
                this.isLoading = false;
            }
        }

        const deviceCommand = this.device.meta.find((item) => item.hasOwnProperty('device_command'))?.device_command;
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
