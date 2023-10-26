import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';

export default class FlespiSettingsComponent extends Component {
    @service fetch;
    @service notifications;
    @tracked streamUrl;
    @tracked isLoading = false;

    constructor() {
        super(...arguments);
        this.loadFlespiOptions();
    }

    loadFlespiOptions() {
        this.fetch
            .get('settings', {}, { namespace: 'flespi/int/v1' })
            .then(({ streamUrl }) => {
                this.streamUrl = streamUrl;
            })
            .catch((error) => {
                this.notifications.serverError(error);
            });
    }

    @action save() {
        this.isLoading = true;

        this.fetch
            .post('settings', { streamUrl: this.streamUrl }, { namespace: 'flespi/int/v1' })
            .then(({ streamUrl }) => {
                this.streamUrl = streamUrl;
            })
            .catch((error) => {
                this.notifications.serverError(error);
            })
            .finally(() => {
                this.isLoading = false;
            });
    }
}
