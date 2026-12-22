import app from 'flarum/forum/app';
import { bootForum } from './fixtures';
import { actorTargets, availableTargets, browserTarget, isReadersLanguage } from '../../../src/forum/utils/targets';
import TranslateButton from '../../../src/forum/components/TranslateButton';
import languageDirection from '../../../src/common/utils/languageDirection';

function browserSpeaks(...languages: string[]) {
  Object.defineProperty(window.navigator, 'languages', { value: languages, configurable: true });
}

describe('translating into the browser language', () => {
  beforeAll(() => bootForum());

  beforeEach(() => {
    app.forum.pushAttributes({
      'fof-translate.canTranslate': true,
      'fof-translate.targetLanguages': ['en', 'pt-BR'],
      'fof-translate.browserLanguages': ['en', 'pt-BR', 'pl', 'nb'],
    });
  });

  test('nothing changes when the server offers no browser languages', () => {
    app.forum.pushAttributes({ 'fof-translate.browserLanguages': [] });
    browserSpeaks('pl');

    expect(browserTarget()).toBeNull();
    expect(actorTargets()).toEqual(['en', 'pt-BR']);
    expect(isReadersLanguage('en')).toBe(true);
    expect(isReadersLanguage('pl')).toBe(false);
  });

  test('the browser language is offered beside the forum languages, first', () => {
    browserSpeaks('pl-PL', 'en');

    expect(actorTargets()).toEqual(['en', 'pt-BR', 'pl']);
    expect(TranslateButton.targetsFor(actorTargets(), 'de')).toEqual(['pl', 'en', 'pt-BR']);
  });

  test('content in the forum language is offered in the browser language', () => {
    browserSpeaks('pl');

    expect(isReadersLanguage('en')).toBe(false);
    expect(availableTargets('en')).toEqual(['pt-BR', 'pl']);
  });

  test('content in the browser language needs no translation', () => {
    browserSpeaks('pl');

    expect(isReadersLanguage('pl')).toBe(true);
  });

  test('a variant of a forum language uses the forum’s own', () => {
    browserSpeaks('pt-PT');

    expect(browserTarget()).toBe('pt-BR');
    expect(actorTargets()).toEqual(['en', 'pt-BR']);
  });

  test('an exact variant wins over another one of the same language', () => {
    app.forum.pushAttributes({ 'fof-translate.browserLanguages': ['zh-Hans', 'zh_Hant'] });
    browserSpeaks('zh-hant');

    expect(browserTarget()).toBe('zh_Hant');
  });

  test('a language the driver does not support falls back to the forum language', () => {
    browserSpeaks('ja', 'pl');

    expect(browserTarget()).toBeNull();
    expect(isReadersLanguage('en')).toBe(true);
  });

  test('Norwegian is recognised under either of its codes', () => {
    browserSpeaks('no');

    expect(browserTarget()).toBe('nb');
    expect(isReadersLanguage('no')).toBe(true);
  });

  test('without browser languages, Norwegian codes are told apart as before', () => {
    app.forum.pushAttributes({ 'fof-translate.browserLanguages': [], 'fof-translate.targetLanguages': ['nb'] });
    browserSpeaks('no');

    expect(availableTargets('no')).toEqual(['nb']);
  });

  test('Filipino is recognised under the code drivers use', () => {
    app.forum.pushAttributes({ 'fof-translate.browserLanguages': ['en', 'tl'] });
    browserSpeaks('fil-PH');

    expect(browserTarget()).toBe('tl');
  });

  test('a reader who may not translate is offered nothing', () => {
    app.forum.pushAttributes({ 'fof-translate.canTranslate': false });
    browserSpeaks('pl');

    expect(actorTargets()).toEqual([]);
  });
});

test('languageDirection knows right-to-left languages', () => {
  expect(languageDirection('ar')).toBe('rtl');
  expect(languageDirection('fa-IR')).toBe('rtl');
  expect(languageDirection('he')).toBe('rtl');
  expect(languageDirection('pl')).toBe('ltr');
  expect(languageDirection('pa')).toBe('ltr');
  expect(languageDirection('pa_Arab')).toBe('rtl');
  expect(languageDirection('sd-Deva')).toBe('ltr');
  expect(languageDirection('not a tag')).toBeUndefined();
  expect(languageDirection(null)).toBeUndefined();
});
