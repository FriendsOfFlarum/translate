const RTL_SCRIPTS = ['Adlm', 'Arab', 'Hebr', 'Nkoo', 'Rohg', 'Syrc', 'Thaa'];

/**
 * Text direction of a language, for the `dir` of content that may run against the page's own direction.
 */
export default function languageDirection(code: string | null | undefined): 'rtl' | 'ltr' | undefined {
  if (!code) return undefined;

  try {
    const { script } = new Intl.Locale(code.replace(/_/g, '-')).maximize();

    return script && RTL_SCRIPTS.includes(script) ? 'rtl' : 'ltr';
  } catch {
    // Intl throws a RangeError on malformed tags.
    return undefined;
  }
}
