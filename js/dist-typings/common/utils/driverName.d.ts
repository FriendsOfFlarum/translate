/**
 * Display name of a translation driver; third-party drivers without a
 * locale string fall back to their name. Claude, OpenAI and Ollama are
 * no longer drivers, but translations they made still name them.
 */
export default function driverName(name: string): string;
