import { jest } from '@jest/globals';
import app from 'flarum/admin/app';
import bootstrapAdmin from '@flarum/jest-config/src/bootstrap/admin';
import type Forum from 'flarum/common/models/Forum';
import { UsageState } from '../../../src/admin/components/UsageReport';

describe('UsageState', () => {
  beforeAll(() => {
    bootstrapAdmin();
    app.forum = app.store.pushObject<Forum>({ type: 'forums', id: '1', attributes: { apiUrl: 'http://localhost/api' } })!;
  });

  afterEach(() => jest.restoreAllMocks());

  test('a slower reply for an earlier period does not replace the chosen one', async () => {
    const replies: Record<string, (value: unknown) => void> = {};
    jest
      .spyOn(app, 'request')
      .mockImplementation(((options: { params: { period: string } }) => new Promise((resolve) => (replies[options.params.period] = resolve))) as never);

    const state = new UsageState();
    const year = state.load('year');
    const week = state.load('week');

    replies.week({ data: 'week figures' });
    await week;
    replies.year({ data: 'year figures' });
    await year;

    expect(state.usage).toBe('week figures');
    expect(state.loading).toBe(false);
  });

  test('a failure is shown, and trying again clears it', async () => {
    const state = new UsageState();

    jest.spyOn(app, 'request').mockRejectedValueOnce(new Error('500') as never);
    await state.load();
    expect([state.failed, state.loading]).toEqual([true, false]);

    jest.spyOn(app, 'request').mockResolvedValueOnce({ data: 'figures' } as never);
    await state.load();
    expect([state.failed, state.usage]).toEqual([false, 'figures']);
  });
});
