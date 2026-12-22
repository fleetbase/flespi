import Component from '@glimmer/component';
import { action } from '@ember/object';

export const SEVERITY_NAMES = { 1: 'Low', 2: 'Medium', 3: 'High', 4: 'Critical' };

/** An alarm's name, after a dot in its severity's colour; opens the alarm. */
export default class TableCellEventWithSeverityComponent extends Component {
    get severity() {
        const severity = parseInt(this.args.row?.severity, 10);
        return SEVERITY_NAMES[severity] ? severity : 0;
    }

    get severityName() {
        return SEVERITY_NAMES[this.severity] ?? 'No severity';
    }

    @action onClick() {
        if (typeof this.args.column?.onClick === 'function') {
            this.args.column.onClick(this.args.row);
        }
    }
}
