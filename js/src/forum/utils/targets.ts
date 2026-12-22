import app from 'flarum/forum/app';

/**
 * Codes browsers or language detection use, by the code drivers use for the same language.
 */
const ALIASES: Record<string, string> = { no: 'nb', fil: 'tl' };

/**
 * Primary language subtag, lowercased: `pt-BR` → `pt`, `zh_Hans` → `zh`.
 */
export function primaryLanguage(code: string | null | undefined): string | null {
  if (!code) return null;

  return code.split(/[-_]/)[0].toLowerCase() || null;
}

/**
 * The target locales worth offering for content in `sourceLang`: every
 * target whose primary language differs from the source, minus the locales
 * the API already refused for this content. An unknown source keeps every
 * other target.
 */
export function filterTargets(
  targets: readonly string[],
  sourceLang: string | null | undefined,
  unavailable: ReadonlySet<string> = new Set()
): string[] {
  const source = primaryLanguage(sourceLang);

  return targets.filter(
    (code, index) => !!code && targets.indexOf(code) === index && !unavailable.has(code) && (!source || primaryLanguage(code) !== source)
  );
}

function driverLanguage(code: string | null | undefined): string | null {
  const primary = primaryLanguage(code);

  return primary && (ALIASES[primary] ?? primary);
}

/**
 * The target for the browser's first language, preferring the forum's own locale for it
 * so that variants share one stored translation. The server offers nothing to match when
 * the setting is off or the reader chose a forum language themselves.
 */
export function browserTarget(): string | null {
  const offered = app.forum.attribute<string[] | undefined>('fof-translate.browserLanguages');

  if (!Array.isArray(offered) || !offered.length) return null;

  const language = window.navigator.languages?.[0] ?? window.navigator.language;
  const normalize = (code: string) => code.replace(/_/g, '-').toLowerCase();

  if (!language) return null;

  return (
    offered.find((code) => normalize(code) === normalize(language)) ??
    offered.find((code) => driverLanguage(code) === driverLanguage(language)) ??
    null
  );
}

/**
 * Whether content in `sourceLang` is already in the reader's own language. Such
 * content gets no translate control at all: translating into other forum
 * languages is for content the reader cannot read, not for content they can.
 */
export function isReadersLanguage(sourceLang: string | null | undefined): boolean {
  const browser = browserTarget();

  if (browser) return !!sourceLang && driverLanguage(sourceLang) === driverLanguage(browser);

  const source = primaryLanguage(sourceLang);

  return !!source && source === primaryLanguage(app.translator.getLocale());
}

/**
 * The locales the current actor may translate into, per the forum payload, and their browser language.
 */
export function actorTargets(): string[] {
  if (!app.forum.attribute<boolean>('fof-translate.canTranslate')) return [];

  const targets = app.forum.attribute<string[] | undefined>('fof-translate.targetLanguages');

  const browser = browserTarget();

  return [...new Set([...(Array.isArray(targets) ? targets : []), ...(browser ? [browser] : [])])];
}

/**
 * Targets on offer for a piece of content in `sourceLang`, for the current actor.
 */
export function availableTargets(sourceLang: string | null | undefined, unavailable?: ReadonlySet<string>): string[] {
  return filterTargets(actorTargets(), sourceLang, unavailable);
}

/**
 * Order targets so the reader's own language comes first.
 */
export function sortTargets(targets: string[]): string[] {
  const locale = browserTarget() ?? app.translator.getLocale();

  return [...targets].sort((a, b) => Number(b === locale) - Number(a === locale));
}
