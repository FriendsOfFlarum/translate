import app from 'flarum/admin/app';
import Component from 'flarum/common/Component';
import Alert from 'flarum/common/components/Alert';
import type Mithril from 'mithril';
import { AI_DRIVER, findDriver } from './drivers';

/**
 * Warning at the top of the settings page while no usable driver is saved,
 * e.g. after upgrading from ianm/translate with the removed Google (free) driver.
 */
export default class DriverNotice extends Component {
  view(): Mithril.Children {
    // The saved value: `configured` in the payload describes what is saved, not the unsaved form.
    const saved = app.data.settings['fof-translate.driver'];
    const driver = findDriver(saved);

    if (driver?.configured) return null;

    // Saved, but unregistered: the AI extension was disabled, or the upgrade moved an OpenAI, Claude or Ollama setup to it.
    const aiMissing = saved === AI_DRIVER && !driver;

    return (
      <Alert type="warning" dismissible={false} className="FofTranslateDriverNotice">
        {app.translator.trans(
          aiMissing ? 'fof-translate.admin.settings.ai.extension_disabled_notice' : 'fof-translate.admin.settings.disabled_notice'
        )}
      </Alert>
    );
  }
}
