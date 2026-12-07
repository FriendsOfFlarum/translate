import type Mithril from 'mithril';
import type { DriverInfo } from './types';
export declare const RECOMMENDED_DRIVER = "ai";
/**
 * The AI driver is registered only while flarum/ai is enabled.
 */
export declare const AI_DRIVER = "ai";
/**
 * Drivers from the admin payload, the recommended one first, then the
 * bundled ones, then third-party drivers alphabetically.
 */
export declare function drivers(): DriverInfo[];
export declare function findDriver(name: string | null | undefined): DriverInfo | undefined;
/**
 * A link to a tab of the AI extension's page, opened in a new tab so unsaved settings here are kept.
 * The admin routes by hash, which app.route() leaves out.
 */
export declare function aiPageLink(tab: 'connections' | 'features' | 'permissions'): Mithril.Vnode;
