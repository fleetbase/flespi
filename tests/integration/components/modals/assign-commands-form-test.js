import { module, test } from 'qunit';
import { setupRenderingTest } from 'dummy/tests/helpers';
import { render } from '@ember/test-helpers';
import { hbs } from 'ember-cli-htmlbars';

module('Integration | Component | modals/assign-commands-form', function (hooks) {
  setupRenderingTest(hooks);

  test('it renders', async function (assert) {
    // Set any properties with this.set('myProperty', 'value');
    // Handle any actions with this.set('myAction', function(val) { ... });

    await render(hbs`<Modals::AssignCommandsForm />`);

    assert.dom(this.element).hasText('');

    // Template block usage:
    await render(hbs`
      <Modals::AssignCommandsForm>
        template block text
      </Modals::AssignCommandsForm>
    `);

    assert.dom(this.element).hasText('template block text');
  });
});
