import app from 'flarum/admin/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import ItemList from 'flarum/common/utils/ItemList';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Select from 'flarum/common/components/Select';
import extractText from 'flarum/common/utils/extractText';
import formatNumber from 'flarum/common/utils/formatNumber';
import type ExtensionPage from 'flarum/admin/components/ExtensionPage';
import type Mithril from 'mithril';
import LangDisplayName from '../../common/utils/LangDisplayName';

export type UsagePeriod = 'week' | 'month' | 'year';

export interface Usage {
  /** The day of the oldest counts still kept; `null` when there are none. */
  countedSince: string | null;
  totals: { requests: number; served: number; translated: number };
  /** Per day, or per month for the last year. */
  series: { date: string; requests: number }[];
  languages: { language: string; requests: number; enabled: boolean }[];
  posts: { id: number; number: number; title: string; url: string; requests: number }[];
  discussions: { id: number; title: string; url: string; requests: number }[];
  stored: { posts: number; discussions: number; polls: number };
}

export interface UsageColumn<Row> {
  heading: Mithril.Children;
  cell: (row: Row) => Mithril.Children;
  numeric?: boolean;
}

/**
 * The report on screen, kept per settings page visit so it survives redraws and tab switches.
 */
export class UsageState {
  period: UsagePeriod = 'month';
  usage: Usage | null = null;
  loading = false;
  failed = false;

  protected request = 0;

  load(period: UsagePeriod = this.period): Promise<void> {
    const request = ++this.request;

    this.period = period;
    this.loading = true;
    this.failed = false;

    return app
      .request<{ data: Usage }>({
        method: 'GET',
        url: `${app.forum.attribute<string>('apiUrl')}/fof-translate/usage`,
        params: { period },
        errorHandler: () => {},
      })
      .then(
        (response) => this.settle(request, response.data),
        () => this.settle(request, null)
      );
  }

  /**
   * Only the latest request counts: an earlier period's reply can arrive last.
   */
  protected settle(request: number, usage: Usage | null) {
    if (request !== this.request) return;

    this.usage = usage;
    this.failed = !usage;
    this.loading = false;
    m.redraw();
  }
}

const states = new WeakMap<ExtensionPage, UsageState>();

export interface IUsageReportAttrs extends ComponentAttrs {
  page: ExtensionPage;
}

export default class UsageReport extends Component<IUsageReportAttrs> {
  report!: UsageState;

  oninit(vnode: Mithril.Vnode<IUsageReportAttrs, this>) {
    super.oninit(vnode);

    let state = states.get(this.attrs.page);

    if (!state) {
      state = new UsageState();
      states.set(this.attrs.page, state);
      state.load();
    }

    this.report = state;
  }

  view(): Mithril.Children {
    const { usage, loading, failed, period } = this.report;

    return (
      <div className="FofTranslateUsage" aria-busy={loading ? 'true' : 'false'}>
        <div className="FofTranslateUsage-period">
          <Select
            value={period}
            options={{
              week: app.translator.trans('fof-translate.admin.usage.period_options.week', {}, true),
              month: app.translator.trans('fof-translate.admin.usage.period_options.month', {}, true),
              year: app.translator.trans('fof-translate.admin.usage.period_options.year', {}, true),
            }}
            wrapperAttrs={{ className: 'FofTranslateUsage-periodSelect' }}
            aria-label={app.translator.trans('fof-translate.admin.usage.period_label', {}, true)}
            onchange={(value: UsagePeriod) => this.report.load(value)}
          />
          {loading && usage && <LoadingIndicator display="inline" size="small" />}
        </div>

        {failed ? this.failedView() : usage ? this.usageView(usage) : <LoadingIndicator />}
      </div>
    );
  }

  failedView(): Mithril.Children {
    return (
      <p className="helpText" role="alert">
        {app.translator.trans('fof-translate.admin.usage.load_failed_text')}{' '}
        <Button className="Button Button--link" onclick={() => this.report.load()}>
          {app.translator.trans('fof-translate.admin.usage.retry_button')}
        </Button>
      </p>
    );
  }

  usageView(usage: Usage): Mithril.Children {
    return this.usageItems(usage).toArray();
  }

  usageItems(usage: Usage): ItemList<Mithril.Children> {
    const items = new ItemList<Mithril.Children>();

    items.add('totals', <dl className="FofTranslateUsage-totals">{this.totalItems(usage).toArray()}</dl>, 100);

    if (usage.totals.requests > 0) {
      items.add('chart', this.chart(usage.series), 80);
      items.add('tables', <div className="FofTranslateUsage-tables">{this.tableItems(usage).toArray()}</div>, 60);
    } else {
      items.add('empty', this.emptyView(usage), 60);
    }

    items.add('coverage', this.coverageView(usage), 40);

    return items;
  }

  totalItems(usage: Usage): ItemList<Mithril.Children> {
    const items = new ItemList<Mithril.Children>();
    const { requests, served, translated } = usage.totals;

    items.add('requests', this.total('requests', formatNumber(requests)), 30);
    items.add('new', this.total('new', formatNumber(translated)), 20);
    items.add('cached', this.total('cached', served ? `${Math.floor(((served - translated) * 100) / served)}%` : '–'), 10);

    return items;
  }

  tableItems(usage: Usage): ItemList<Mithril.Children> {
    const items = new ItemList<Mithril.Children>();

    items.add('languages', this.table('languages', usage.languages, this.languageColumns()), 30);
    items.add('posts', this.table('posts', usage.posts, this.postColumns()), 20);
    items.add('discussions', this.table('discussions', usage.discussions, this.discussionColumns()), 10);

    return items;
  }

  languageColumns(): ItemList<UsageColumn<Usage['languages'][number]>> {
    return this.columns((row) => this.languageName(row));
  }

  postColumns(): ItemList<UsageColumn<Usage['posts'][number]>> {
    return this.columns((row) =>
      this.link(row.url, app.translator.trans('fof-translate.admin.usage.post_text', { title: row.title, number: row.number }))
    );
  }

  discussionColumns(): ItemList<UsageColumn<Usage['discussions'][number]>> {
    return this.columns((row) => this.link(row.url, row.title));
  }

  columns<Row extends { requests: number }>(name: (row: Row) => Mithril.Children): ItemList<UsageColumn<Row>> {
    const items = new ItemList<UsageColumn<Row>>();

    items.add('name', { heading: app.translator.trans('fof-translate.admin.usage.name_column'), cell: name }, 20);
    items.add(
      'requests',
      { heading: app.translator.trans('fof-translate.admin.usage.requests_column'), cell: (row) => formatNumber(row.requests), numeric: true },
      10
    );

    return items;
  }

  languageName({ language, enabled }: Usage['languages'][number]): Mithril.Children {
    return [
      LangDisplayName(language),
      !enabled && <span className="FofTranslateUsage-noPack">{app.translator.trans('fof-translate.admin.usage.no_language_pack_text')}</span>,
    ];
  }

  emptyView(usage: Usage): Mithril.Children {
    return (
      <p className="helpText">
        {app.translator.trans(usage.countedSince ? 'fof-translate.admin.usage.empty_text' : 'fof-translate.admin.usage.not_counted_text')}
      </p>
    );
  }

  coverageView(usage: Usage): Mithril.Children {
    return (
      <p className="helpText">
        {usage.countedSince && [
          app.translator.trans('fof-translate.admin.usage.counted_since_text', { date: dayjs(usage.countedSince).format('LL') }),
          ' ',
        ]}
        {app.translator.trans('fof-translate.admin.usage.stored_text', { ...usage.stored })}
      </p>
    );
  }

  total(name: 'requests' | 'new' | 'cached', value: string): Mithril.Children {
    return (
      <div className="FofTranslateUsage-total">
        <dt>{app.translator.trans(`fof-translate.admin.usage.${name}_label`)}</dt>
        <dd className="FofTranslateUsage-value">{value}</dd>
        <dd className="helpText">{app.translator.trans(`fof-translate.admin.usage.${name}_help`)}</dd>
      </div>
    );
  }

  chart(series: Usage['series']): Mithril.Children {
    // A year comes as twelve months; `period` may already be the next one being loaded.
    const monthly = series.length === 12;
    const format = (date: string) => dayjs(date).format(monthly ? 'MMMM YYYY' : 'll');
    const peak = series.reduce((top, bar) => (bar.requests > top.requests ? bar : top));
    const total = series.reduce((sum, bar) => sum + bar.requests, 0);

    const summary = extractText(
      app.translator.trans(monthly ? 'fof-translate.admin.usage.chart_month_label' : 'fof-translate.admin.usage.chart_label', {
        total,
        peak: formatNumber(peak.requests),
        date: format(peak.date),
      })
    );

    return (
      <figure className="FofTranslateUsage-chart">
        <div className="FofTranslateUsage-bars" role="img" aria-label={summary}>
          {series.map((bar) => (
            <span
              key={bar.date}
              className="FofTranslateUsage-bar"
              style={{ height: `${(bar.requests / peak.requests) * 100}%` }}
              title={`${format(bar.date)}: ${formatNumber(bar.requests)}`}
            />
          ))}
        </div>
        <div className="FofTranslateUsage-axis" aria-hidden="true">
          <span>{format(series[0].date)}</span>
          <span>{format(series[series.length - 1].date)}</span>
        </div>
        <figcaption className="helpText">{summary}</figcaption>
      </figure>
    );
  }

  table<Row>(name: 'languages' | 'posts' | 'discussions', rows: Row[], columns: ItemList<UsageColumn<Row>>): Mithril.Children {
    if (!rows.length) return null;

    const cells = columns.toArray().map(({ heading, cell, numeric }) => ({
      heading,
      cell,
      className: numeric ? 'FofTranslateUsage-number' : undefined,
    }));

    return (
      <div className="FofTranslateUsage-tableWrapper">
        <table className="FofTranslateUsage-table">
          <caption>{app.translator.trans(`fof-translate.admin.usage.${name}_heading`)}</caption>
          <thead>
            <tr>
              {cells.map(({ heading, className }) => (
                <th scope="col" className={className}>
                  {heading}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr>
                {cells.map(({ cell, className }) => (
                  <td className={className}>{cell(row)}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
        {name !== 'languages' && <p className="helpText">{app.translator.trans(`fof-translate.admin.usage.${name}_help`)}</p>}
      </div>
    );
  }

  /**
   * In a new tab, so following it does not leave unsaved settings behind.
   */
  link(href: string, label: Mithril.Children): Mithril.Children {
    return (
      <a href={href} target="_blank" rel="noopener noreferrer">
        {label}
      </a>
    );
  }
}
