import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import type ExtensionPage from 'flarum/admin/components/ExtensionPage';
import commonExtend from '../common/extend';
import DriverNotice from './components/DriverNotice';
import DriverSettings from './components/DriverSettings';
import GlossaryEditor from './components/GlossaryEditor';
import LanguageDetection from './components/LanguageDetection';
import UsageReport from './components/UsageReport';
import { driverName } from './components/driverLabels';
import { AI_DRIVER, drivers, findDriver, RECOMMENDED_DRIVER } from './components/drivers';
import type Mithril from 'mithril';

function driverOptions(): Record<string, string> {
  const options: Record<string, string> = {
    '': app.translator.trans('fof-translate.admin.settings.driver_none_option', {}, true),
  };

  drivers().forEach((driver) => {
    let label = driverName(driver.name);

    if (driver.name === RECOMMENDED_DRIVER) {
      label = app.translator.trans('fof-translate.admin.settings.driver_recommended_option', { driver: label }, true);
    } else if (driver.name === 'google') {
      label = app.translator.trans('fof-translate.admin.settings.driver_unofficial_option', { driver: label }, true);
    }

    options[driver.name] = label;
  });

  return options;
}

function driverHelp(): Mithril.Children {
  const help = app.translator.trans('fof-translate.admin.settings.driver_help');

  if (findDriver(AI_DRIVER)) return help;

  return [help, ' ', app.translator.trans('fof-translate.admin.settings.ai.enable_extension_help')];
}

export default [
  ...commonExtend,

  new Extend.Admin()
    .generalIndexItems('settings', () => [
      {
        id: 'fof-translate.glossary',
        label: app.translator.trans('fof-translate.admin.settings.glossary.label', {}, true),
        help: app.translator.trans('fof-translate.admin.settings.glossary.help', {}, true),
      },
      {
        id: 'fof-translate.detection',
        label: app.translator.trans('fof-translate.admin.sections.detection.label', {}, true),
        help: app.translator.trans('fof-translate.admin.sections.detection.description', {}, true),
        link: app.route('extension', { id: 'fof-translate', tab: 'detection' }),
      },
      {
        id: 'fof-translate.usage',
        label: app.translator.trans('fof-translate.admin.sections.usage.label', {}, true),
        help: app.translator.trans('fof-translate.admin.sections.usage.description', {}, true),
        link: app.route('extension', { id: 'fof-translate', tab: 'usage' }),
      },
    ])
    .tab(
      () => ({
        id: 'translation',
        label: app.translator.trans('fof-translate.admin.tabs.translation'),
        icon: 'fas fa-language',
      }),
      20
    )
    .tab(
      () => ({
        id: 'detection',
        label: app.translator.trans('fof-translate.admin.tabs.detection'),
        icon: 'fas fa-magnifying-glass',
      }),
      10
    )
    .tab(
      () => ({
        id: 'usage',
        label: app.translator.trans('fof-translate.admin.tabs.usage'),
        icon: 'fas fa-chart-bar',
      }),
      5
    )
    .section(
      () => ({
        id: 'provider',
        tab: 'translation',
        icon: 'fas fa-plug',
        label: app.translator.trans('fof-translate.admin.sections.provider.label'),
        description: app.translator.trans('fof-translate.admin.sections.provider.description'),
      }),
      40
    )
    .section(
      () => ({
        id: 'reading',
        tab: 'translation',
        icon: 'fas fa-book-open',
        label: app.translator.trans('fof-translate.admin.sections.reading.label'),
        description: app.translator.trans('fof-translate.admin.sections.reading.description'),
      }),
      30
    )
    .section(
      () => ({
        id: 'requests',
        tab: 'translation',
        icon: 'fas fa-gauge',
        label: app.translator.trans('fof-translate.admin.sections.requests.label'),
        description: app.translator.trans('fof-translate.admin.sections.requests.description'),
      }),
      20
    )
    .section(
      () => ({
        id: 'detection',
        tab: 'detection',
        icon: 'fas fa-magnifying-glass',
        label: app.translator.trans('fof-translate.admin.sections.detection.label'),
        description: app.translator.trans('fof-translate.admin.sections.detection.description'),
      }),
      10
    )
    .section(
      () => ({
        id: 'usage',
        tab: 'usage',
        icon: 'fas fa-chart-bar',
        label: app.translator.trans('fof-translate.admin.sections.usage.label'),
        description: app.translator.trans('fof-translate.admin.sections.usage.description'),
      }),
      10
    )
    .customSetting(() => <DriverNotice />, 1000, 'provider')
    .setting(
      () => ({
        setting: 'fof-translate.driver',
        section: 'provider',
        type: 'select',
        label: app.translator.trans('fof-translate.admin.settings.driver_label'),
        help: driverHelp(),
        options: driverOptions(),
      }),
      100
    )
    .customSetting(
      function (this: ExtensionPage) {
        return <DriverSettings page={this} />;
      },
      90,
      'provider'
    )
    .setting(
      () => ({
        setting: 'fof-translate.translate-all-enabled',
        section: 'reading',
        type: 'switch',
        label: app.translator.trans('fof-translate.admin.settings.translate_all_enabled_label'),
        help: app.translator.trans('fof-translate.admin.settings.translate_all_enabled_help'),
      }),
      80
    )
    .setting(
      () => ({
        setting: 'fof-translate.offered-languages',
        section: 'reading',
        type: 'select',
        label: app.translator.trans('fof-translate.admin.settings.offered_languages_label'),
        help: app.translator.trans('fof-translate.admin.settings.offered_languages_help'),
        options: {
          forum: app.translator.trans('fof-translate.admin.settings.offered_languages_options.forum', {}, true),
          browser: app.translator.trans('fof-translate.admin.settings.offered_languages_options.browser', {}, true),
        },
      }),
      78
    )
    .setting(
      () => ({
        setting: 'fof-translate.post-translation-display',
        section: 'reading',
        type: 'select',
        label: app.translator.trans('fof-translate.admin.settings.post_translation_display_label'),
        help: app.translator.trans('fof-translate.admin.settings.post_translation_display_help'),
        options: {
          below: app.translator.trans('fof-translate.admin.settings.post_translation_display_options.below', {}, true),
          replace: app.translator.trans('fof-translate.admin.settings.post_translation_display_options.replace', {}, true),
        },
      }),
      75
    )
    .setting(
      () => ({
        setting: 'fof-translate.use-native-locale-names',
        section: 'reading',
        type: 'switch',
        label: app.translator.trans('fof-translate.admin.settings.use_native_locale_names_label'),
        help: app.translator.trans('fof-translate.admin.settings.use_native_locale_names_help'),
      }),
      70
    )
    .customSetting(
      function (this: ExtensionPage) {
        return <GlossaryEditor page={this} />;
      },
      60,
      'requests'
    )
    .setting(
      () => ({
        setting: 'fof-translate.throttle_per_minute',
        section: 'requests',
        type: 'number',
        min: 0,
        label: app.translator.trans('fof-translate.admin.settings.throttle_per_minute_label'),
        help: app.translator.trans('fof-translate.admin.settings.throttle_per_minute_help'),
      }),
      50
    )
    .setting(
      () => ({
        setting: 'fof-translate.short_content_length',
        section: 'detection',
        type: 'number',
        min: 0,
        label: app.translator.trans('fof-translate.admin.settings.short_content_length_label'),
        help: app.translator.trans('fof-translate.admin.settings.short_content_length_help'),
      }),
      40
    )
    .customSetting(
      function (this: ExtensionPage) {
        return <LanguageDetection page={this} />;
      },
      30,
      'detection'
    )
    .customSetting(
      function (this: ExtensionPage) {
        return <UsageReport page={this} />;
      },
      10,
      'usage'
    )
    .permission(
      () => ({
        icon: 'fas fa-language',
        label: app.translator.trans('fof-translate.admin.permissions.translate_label'),
        permission: 'fof-translate.translate',
        allowGuest: true,
      }),
      'view'
    )
    .permission(
      () => ({
        icon: 'fas fa-globe',
        label: app.translator.trans('fof-translate.admin.permissions.translate_any_language_label'),
        permission: 'fof-translate.translateAnyLanguage',
        allowGuest: true,
      }),
      'reply'
    )
    .permission(
      () => ({
        icon: 'fas fa-sync',
        label: app.translator.trans('fof-translate.admin.permissions.refresh_label'),
        permission: 'fof-translate.refresh',
      }),
      'moderate'
    ),
] satisfies object[];
