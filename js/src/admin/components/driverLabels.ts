import app from 'flarum/admin/app';
import type Mithril from 'mithril';
import driverName from '../../common/utils/driverName';
import { aiPageLink } from './drivers';

export { driverName };

type FieldText = { label: () => Mithril.Children; help?: () => Mithril.Children };

const fieldTexts: Record<string, FieldText> = {
  'ai.en_variant': {
    label: () => app.translator.trans('fof-translate.admin.settings.ai.en_variant_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.ai.en_variant_help'),
  },
  'ai.de_variant': {
    label: () => app.translator.trans('fof-translate.admin.settings.ai.de_variant_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.ai.de_variant_help'),
  },
  'ai.timeout': {
    label: () => app.translator.trans('fof-translate.admin.settings.timeout_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.timeout_help'),
  },
  'deepl.api_key': {
    label: () => app.translator.trans('fof-translate.admin.settings.deepl.api_key_label'),
  },
  'deepl.formality': {
    label: () => app.translator.trans('fof-translate.admin.settings.deepl.formality_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.deepl.formality_help'),
  },
  'deepl.en_choice': {
    label: () => app.translator.trans('fof-translate.admin.settings.deepl.en_choice_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.deepl.en_choice_help'),
  },
  'deepl.pt_choice': {
    label: () => app.translator.trans('fof-translate.admin.settings.deepl.pt_choice_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.deepl.pt_choice_help'),
  },
  'deepl.model_type': {
    label: () => app.translator.trans('fof-translate.admin.settings.deepl.model_type_label'),
    help: () => app.translator.trans('fof-translate.admin.settings.deepl.model_type_help'),
  },
};

const optionTexts: Record<string, () => string> = {
  'ai.en_variant.en-GB': () => app.translator.trans('fof-translate.admin.settings.english_options.en-GB', {}, true),
  'ai.en_variant.en-US': () => app.translator.trans('fof-translate.admin.settings.english_options.en-US', {}, true),
  'ai.de_variant.casual': () => app.translator.trans('fof-translate.admin.settings.ai.de_variant_options.casual', {}, true),
  'ai.de_variant.swiss': () => app.translator.trans('fof-translate.admin.settings.ai.de_variant_options.swiss', {}, true),
  'deepl.formality.default': () => app.translator.trans('fof-translate.admin.settings.deepl.formality_options.default', {}, true),
  'deepl.formality.prefer_more': () => app.translator.trans('fof-translate.admin.settings.deepl.formality_options.prefer_more', {}, true),
  'deepl.formality.prefer_less': () => app.translator.trans('fof-translate.admin.settings.deepl.formality_options.prefer_less', {}, true),
  'deepl.en_choice.en-US': () => app.translator.trans('fof-translate.admin.settings.english_options.en-US', {}, true),
  'deepl.en_choice.en-GB': () => app.translator.trans('fof-translate.admin.settings.english_options.en-GB', {}, true),
  'deepl.pt_choice.pt-PT': () => app.translator.trans('fof-translate.admin.settings.portuguese_options.pt-PT', {}, true),
  'deepl.pt_choice.pt-BR': () => app.translator.trans('fof-translate.admin.settings.portuguese_options.pt-BR', {}, true),
  'deepl.model_type.latency_optimized': () =>
    app.translator.trans('fof-translate.admin.settings.deepl.model_type_options.latency_optimized', {}, true),
  'deepl.model_type.prefer_quality_optimized': () =>
    app.translator.trans('fof-translate.admin.settings.deepl.model_type_options.prefer_quality_optimized', {}, true),
};

/**
 * Opens in a new tab, so following it does not leave unsaved settings behind.
 */
function externalLink(href: string): Mithril.Vnode {
  return m('a', { href, target: '_blank', rel: 'noopener noreferrer' });
}

const intros: Record<string, () => Mithril.Children> = {
  ai: () =>
    app.translator.trans('fof-translate.admin.settings.ai.intro', {
      features: aiPageLink('features'),
      permissions: aiPageLink('permissions'),
    }),
  deepl: () => app.translator.trans('fof-translate.admin.settings.deepl.intro', { a: externalLink('https://www.deepl.com/products/api') }),
  google: () => app.translator.trans('fof-translate.admin.settings.google.intro'),
};

/**
 * What a bundled driver uses and where to get its API key; null for third-party drivers.
 */
export function driverIntro(driver: string): Mithril.Children {
  return intros[driver]?.() ?? null;
}

export function fieldLabel(driver: string, key: string): Mithril.Children {
  return fieldTexts[`${driver}.${key}`]?.label() ?? key;
}

/**
 * Help text for a driver field; API key fields name the environment variable that overrides them.
 */
export function fieldHelp(driver: string, key: string): Mithril.Children {
  const help = fieldTexts[`${driver}.${key}`]?.help?.();

  if (help) return help;

  if (key === 'api_key') {
    return app.translator.trans('fof-translate.admin.settings.api_key_help', { env: envVar(driver, key) });
  }

  return null;
}

export function optionLabel(driver: string, key: string, value: string): string {
  return optionTexts[`${driver}.${key}.${value}`]?.() || value;
}

export function envVar(driver: string, key: string): string {
  return `FOF_TRANSLATE_${driver}_${key}`.toUpperCase().replace(/[^A-Z0-9_]/g, '_');
}
