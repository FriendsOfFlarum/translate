import app from 'flarum/admin/app';
import type Mithril from 'mithril';
import type { DriverInfo, DriverPayload } from './types';

const order = ['ai', 'deepl', 'google'];

export const RECOMMENDED_DRIVER = 'ai';

/**
 * The AI driver is registered only while flarum/ai is enabled.
 */
export const AI_DRIVER = 'ai';

/**
 * Drivers from the admin payload, the recommended one first, then the
 * bundled ones, then third-party drivers alphabetically.
 */
export function drivers(): DriverInfo[] {
  const payload = (app.data['fof-translate.drivers'] ?? {}) as DriverPayload;

  return Object.values(payload)
    .filter((driver): driver is DriverInfo => !!driver && typeof driver.name === 'string')
    .sort((a, b) => {
      const ia = order.indexOf(a.name);
      const ib = order.indexOf(b.name);

      if (ia !== -1 || ib !== -1) return (ia === -1 ? Infinity : ia) - (ib === -1 ? Infinity : ib);

      return a.name.localeCompare(b.name);
    });
}

export function findDriver(name: string | null | undefined): DriverInfo | undefined {
  return name ? drivers().find((driver) => driver.name === name) : undefined;
}

/**
 * A link to a tab of the AI extension's page, opened in a new tab so unsaved settings here are kept.
 * The admin routes by hash, which app.route() leaves out.
 */
export function aiPageLink(tab: 'connections' | 'features' | 'permissions'): Mithril.Vnode {
  return m('a', { href: '#' + app.route('extension', { id: 'flarum-ai', tab }), target: '_blank', rel: 'noopener' });
}
