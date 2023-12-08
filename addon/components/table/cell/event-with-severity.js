import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { action } from '@ember/object';

export default class TableCellEventWithSeverityComponent extends Component {
    @tracked severityColor = 'grey';
    @tracked severityLevels = [
        {
            severity: 1,
            color: 'green',
        },
        {
            severity: 2,
            color: 'blue',
        },
        {
            severity: 3,
            color: 'yellow',
        },
        {
            severity: 4,
            color: 'red',
        },
    ];

    constructor(owner, { row, column }) {
        super(...arguments);

        this.row = row;
        this.column = column;

        if (row.severity) {
            const severityLevel = this.severityLevels.find(({ severity }) => severity === parseInt(row.severity));

            if (severityLevel) {
                this.severityColor = severityLevel.color;
            }
        }
    }

    @action onClick() {
        if (this.column && typeof this.column.onClick === 'function') {
            this.column.onClick(this.row);
        }
    }
}
