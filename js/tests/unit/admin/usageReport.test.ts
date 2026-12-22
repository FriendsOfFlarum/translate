import { jest } from '@jest/globals';
import mq from 'mithril-query';
import app from 'flarum/admin/app';
import bootstrapAdmin from '@flarum/jest-config/src/bootstrap/admin';
import type ExtensionPage from 'flarum/admin/components/ExtensionPage';
import type Forum from 'flarum/common/models/Forum';
import UsageReport, { type Usage } from '../../../src/admin/components/UsageReport';

const empty: Usage = {
  countedSince: null,
  totals: { requests: 0, served: 0, translated: 0 },
  series: [{ date: '2026-12-01', requests: 0 }],
  languages: [],
  posts: [],
  discussions: [],
  stored: { posts: 0, discussions: 0, polls: 0 },
};

async function render(response: Promise<unknown>) {
  jest.spyOn(app, 'request').mockReturnValue(response as never);
  const report = mq(UsageReport, { page: {} as ExtensionPage });
  await new Promise((resolve) => setTimeout(resolve));
  report.redraw();

  return report;
}

describe('UsageReport', () => {
  beforeAll(() => {
    bootstrapAdmin();
    app.data.locale = 'en';
    app.forum = app.store.pushObject<Forum>({ type: 'forums', id: '1', attributes: { apiUrl: 'http://localhost/api' } })!;
  });

  afterEach(() => jest.restoreAllMocks());

  test('nothing counted yet', async () => {
    const report = await render(Promise.resolve({ data: empty }));

    expect(report.contains('fof-translate.admin.usage.not_counted_text')).toBe(true);
    expect(report.contains('–')).toBe(true);
    expect(report.has('.FofTranslateUsage-chart')).toBe(false);
  });

  test('totals, chart and only the tables with rows', async () => {
    const report = await render(
      Promise.resolve({
        data: {
          ...empty,
          countedSince: '2026-12-01',
          totals: { requests: 4, served: 100, translated: 71 },
          series: [
            { date: '2026-12-01', requests: 1 },
            { date: '2026-12-02', requests: 3 },
          ],
          languages: [
            { language: 'en', requests: 3, enabled: true },
            { language: 'pl', requests: 1, enabled: false },
          ],
          posts: [{ id: 1, number: 2, title: 'Titel', url: 'http://localhost/d/1/2', requests: 4 }],
        },
      })
    );

    expect(report.contains('29%')).toBe(true);
    expect(report.find('.FofTranslateUsage-bar').map((bar: HTMLElement) => bar.style.height)[1]).toBe('100%');
    expect(report.find('.FofTranslateUsage-table')).toHaveLength(2);
    expect(report.find('.FofTranslateUsage-noPack')).toHaveLength(1);
    expect(report.has('a[href="http://localhost/d/1/2"]')).toBe(true);
  });

  test('a failure offers another try', async () => {
    const report = await render(Promise.reject(new Error('500')));

    expect(report.has('[role=alert] .Button')).toBe(true);
  });
});
