import app from 'flarum/common/app';

/**
 * Display name of a translation driver; third-party drivers without a
 * locale string fall back to their name. Claude, OpenAI and Ollama are
 * no longer drivers, but translations they made still name them.
 */
export default function driverName(name: string): string {
  const names: Record<string, () => string> = {
    ai: () => app.translator.trans('fof-translate.lib.drivers.ai', {}, true),
    claude: () => app.translator.trans('fof-translate.lib.drivers.claude', {}, true),
    openai: () => app.translator.trans('fof-translate.lib.drivers.openai', {}, true),
    ollama: () => app.translator.trans('fof-translate.lib.drivers.ollama', {}, true),
    deepl: () => app.translator.trans('fof-translate.lib.drivers.deepl', {}, true),
    google: () => app.translator.trans('fof-translate.lib.drivers.google', {}, true),
  };

  return names[name]?.() || name;
}
