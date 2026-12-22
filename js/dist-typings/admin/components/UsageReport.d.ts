import Component, { type ComponentAttrs } from 'flarum/common/Component';
import ItemList from 'flarum/common/utils/ItemList';
import type ExtensionPage from 'flarum/admin/components/ExtensionPage';
import type Mithril from 'mithril';
export type UsagePeriod = 'week' | 'month' | 'year';
export interface Usage {
    /** The day of the oldest counts still kept; `null` when there are none. */
    countedSince: string | null;
    totals: {
        requests: number;
        served: number;
        translated: number;
    };
    /** Per day, or per month for the last year. */
    series: {
        date: string;
        requests: number;
    }[];
    languages: {
        language: string;
        requests: number;
        enabled: boolean;
    }[];
    posts: {
        id: number;
        number: number;
        title: string;
        url: string;
        requests: number;
    }[];
    discussions: {
        id: number;
        title: string;
        url: string;
        requests: number;
    }[];
    stored: {
        posts: number;
        discussions: number;
        polls: number;
    };
}
export interface UsageColumn<Row> {
    heading: Mithril.Children;
    cell: (row: Row) => Mithril.Children;
    numeric?: boolean;
}
/**
 * The report on screen, kept per settings page visit so it survives redraws and tab switches.
 */
export declare class UsageState {
    period: UsagePeriod;
    usage: Usage | null;
    loading: boolean;
    failed: boolean;
    protected request: number;
    load(period?: UsagePeriod): Promise<void>;
    /**
     * Only the latest request counts: an earlier period's reply can arrive last.
     */
    protected settle(request: number, usage: Usage | null): void;
}
export interface IUsageReportAttrs extends ComponentAttrs {
    page: ExtensionPage;
}
export default class UsageReport extends Component<IUsageReportAttrs> {
    report: UsageState;
    oninit(vnode: Mithril.Vnode<IUsageReportAttrs, this>): void;
    view(): Mithril.Children;
    failedView(): Mithril.Children;
    usageView(usage: Usage): Mithril.Children;
    usageItems(usage: Usage): ItemList<Mithril.Children>;
    totalItems(usage: Usage): ItemList<Mithril.Children>;
    tableItems(usage: Usage): ItemList<Mithril.Children>;
    languageColumns(): ItemList<UsageColumn<Usage['languages'][number]>>;
    postColumns(): ItemList<UsageColumn<Usage['posts'][number]>>;
    discussionColumns(): ItemList<UsageColumn<Usage['discussions'][number]>>;
    columns<Row extends {
        requests: number;
    }>(name: (row: Row) => Mithril.Children): ItemList<UsageColumn<Row>>;
    languageName({ language, enabled }: Usage['languages'][number]): Mithril.Children;
    emptyView(usage: Usage): Mithril.Children;
    coverageView(usage: Usage): Mithril.Children;
    total(name: 'requests' | 'new' | 'cached', value: string): Mithril.Children;
    chart(series: Usage['series']): Mithril.Children;
    table<Row>(name: 'languages' | 'posts' | 'discussions', rows: Row[], columns: ItemList<UsageColumn<Row>>): Mithril.Children;
    /**
     * In a new tab, so following it does not leave unsaved settings behind.
     */
    link(href: string, label: Mithril.Children): Mithril.Children;
}
