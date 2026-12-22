'use client';
import { safeLocalStorage } from '../../src/lib/safe-storage';
import { useEffect, useState } from 'react';
import Link from 'next/link';
import ClientDashboardSupportChat from '../../src/components/ClientDashboardSupportChat';
import { ClientBoxLoader } from '../../src/components/ClientLoaders';
import { clientLogoSrc, isDashboardLanguage } from '../../src/components/ClientDashboardLanguageSelector';
import type { DashboardLanguage } from '../../src/components/ClientDashboardLanguageSelector';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../../src/lib/supabase/browser';
const destinations: { key: string; label: string; href: string }[] = [
  { key: 'schedule-of-fees', label: 'Schedule of Fees', href: '/client-dashboard/schedule-of-fees' },
  { key: 'quotations', label: 'Quotations', href: '/client-dashboard/quotations' },
  { key: 'requirements', label: 'Requirements', href: '/client-dashboard/requirements' },
  { key: 'statements', label: 'Statements', href: '/client-dashboard/statements' },
  { key: 'poa', label: 'POA', href: '/client-dashboard/poa' },
  { key: 'projects', label: 'Project', href: '/client-dashboard/projects' },
  { key: 'notifications', label: 'Notifications', href: '/client-dashboard/notifications' },
  { key: 'doa', label: 'DOA', href: '/client-dashboard/doa' },
];
const displayLabels: Record<string, string> = {
  quotations: 'Quotations',
  'schedule-of-fees': 'Schedule of Fees',
  requirements: 'Requirements',
  statements: 'Statements',
  poa: 'Power of Attorney',
  projects: 'Your Projects',
  notifications: 'Notifications',
  doa: 'Deed of Assignment',
};
type TutorialLink = { card_key: string; title: string; url: string };
type CardAvailability = { card_key: string; is_available: boolean; coming_soon: boolean };
type UpdateItem = Record<string, unknown>;
type CardUpdate = { count: number; failed: boolean };
const cardUpdateSources: Array<{ key: string; path: string; pagePath?: (page: number) => string; getItems: (body: unknown) => UpdateItem[]; dateFields: string[] }> = [
  { key: 'schedule-of-fees', path: 'schedule-of-fees', getItems: body => readDataArray(body), dateFields: ['last_modified'] },
  { key: 'quotations', path: 'quotations?page=1&page_size=100&sort=created_at', pagePath: page => `quotations?page=${page}&page_size=100&sort=created_at`, getItems: body => readDataArray(body), dateFields: ['created_at', 'updated_at'] },
  { key: 'requirements', path: 'requirements?page=1&page_size=100', pagePath: page => `requirements?page=${page}&page_size=100`, getItems: body => readDataArray(body), dateFields: ['created_at', 'updated_at'] },
  { key: 'statements', path: 'statements', getItems: body => readArray(body), dateFields: ['created_at', 'updated_at'] },
  { key: 'poa', path: 'poa', getItems: body => readDataArray(body), dateFields: ['last_modified', 'updated_at', 'created_at'] },
  { key: 'projects', path: 'projects?page=1&page_size=100', pagePath: page => `projects?page=${page}&page_size=100`, getItems: body => readDataArray(body), dateFields: ['created_at', 'updated_at'] },
  { key: 'notifications', path: 'notifications', getItems: body => readArray(body), dateFields: ['created_at', 'updated_at'] },
];

/** A 503 means the service is not available here (for example, document storage not configured locally). */
function updateCheckError(message: string, status: number) {
  return Object.assign(new Error(message), { serviceUnavailable: status === 503 });
}

/** Expected "service unavailable" failures: a development-only warning, not an error. Anything else is logged as an error. */
function reportUpdateCheckFailure(name: string, cause: unknown) {
  if (cause instanceof Error && 'serviceUnavailable' in cause && cause.serviceUnavailable) {
    if (process.env.NODE_ENV !== 'production') console.warn(`Unread updates for ${name} are unavailable (${cause.message}). Not checked again until the page reloads.`);
    return true;
  }
  console.error(`Could not load unread updates for ${name}:`, cause);
  return false;
}

function readArray(body: unknown): UpdateItem[] {
  if (!Array.isArray(body)) throw new Error('The service returned an unexpected update format.');
  if (body.some(item => !item || typeof item !== 'object' || Array.isArray(item))) throw new Error('The service returned an invalid update record.');
  return body as UpdateItem[];
}

function readNamedArray(body: unknown, name: string): UpdateItem[] {
  if (!body || typeof body !== 'object' || !(name in body)) throw new Error('The service returned an unexpected update format.');
  return readArray((body as Record<string, unknown>)[name]);
}

function readDataArray(body: unknown): UpdateItem[] {
  return readNamedArray(body, 'data');
}

export default function ClientDashboardPage() {
  const [language, setLanguage] = useState<DashboardLanguage>('en');
  const [tutorials, setTutorials] = useState<Record<string, TutorialLink>>({});
  const [tutorialsLoaded, setTutorialsLoaded] = useState(false);
  const [tutorialsFailed, setTutorialsFailed] = useState(false);
  const [availability, setAvailability] = useState<Record<string, boolean>>({});
  const [comingSoon, setComingSoon] = useState<Record<string, boolean>>({});
  const [cardSettingsLoaded, setCardSettingsLoaded] = useState(false);
  const [cardSettingsFailed, setCardSettingsFailed] = useState(false);
  const [cardUpdates, setCardUpdates] = useState<Record<string, CardUpdate>>({});
  const [supportContext, setSupportContext] = useState<string | null>(null);
  const [activeTutorial, setActiveTutorial] = useState<TutorialLink | null>(null);
  useEffect(() => {
    const saved = safeLocalStorage.get('aipt-client-dashboard-language');
    if (isDashboardLanguage(saved)) setLanguage(saved);
    const handleLanguageChange = (event: Event) => {
      const code = (event as CustomEvent<unknown>).detail;
      if (isDashboardLanguage(code)) setLanguage(code);
    };
    window.addEventListener('aipt-client-dashboard-language-change', handleLanguageChange);
    return () => window.removeEventListener('aipt-client-dashboard-language-change', handleLanguageChange);
  }, []);
  useEffect(() => {
    if (!activeTutorial) return;
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setActiveTutorial(null);
    };
    window.addEventListener('keydown', closeOnEscape);
    return () => window.removeEventListener('keydown', closeOnEscape);
  }, [activeTutorial]);
  useEffect(() => {
    let active = true;
    let loading = false;
    const unavailable = new Set<string>(); // services that returned 503; skipped until the page reloads
    const allFailed = () => Object.fromEntries(cardUpdateSources.map(({ key }) => [key, { count: 0, failed: true }]));
    const loadCardUpdates = async () => {
      if (loading) return;
      if (unavailable.has('client-updates')) return;
      loading = true;
      try {
        const supabase = getSupabaseBrowserClient();
        if (!supabase) throw new Error('Supabase is not configured.');
        const session = (await supabase.auth.getSession()).data.session;
        if (!session) throw new Error('Please sign in to view client updates.');
        const readResponse = await fetchSupabaseFunction('client-updates', { headers: { Authorization: `Bearer ${session.access_token}` } });
        const readBody: unknown = await readResponse.json().catch(() => ({}));
        if (!readResponse.ok) {
          const message = readBody && typeof readBody === 'object' && 'error' in readBody ? String(readBody.error) : 'Unable to load update status.';
          throw updateCheckError(message, readResponse.status);
        }
        if (!readBody || typeof readBody !== 'object' || !('data' in readBody) || !readBody.data || typeof readBody.data !== 'object' || Array.isArray(readBody.data)) {
          throw new Error('The update status service returned an invalid response.');
        }
        const readAt = readBody.data as Record<string, string | null>;
        const results: [string, { count: number; failed: boolean }][] = [];
        for (const source of cardUpdateSources) {
          if (!active) break;
          if (unavailable.has(source.key)) {
            results.push([source.key, { count: 0, failed: true }]);
            continue;
          }
          try {
            const items: UpdateItem[] = [];
            let page = 1;
            let total = 0;
            do {
              const response = await fetchSupabaseFunction(source.pagePath ? source.pagePath(page) : source.path, { headers: { Authorization: `Bearer ${session.access_token}` } });
              const body: unknown = await response.json().catch(() => ({}));
              if (!response.ok) {
                const message = body && typeof body === 'object' && 'error' in body ? String(body.error) : 'Unable to check for updates.';
                throw updateCheckError(message, response.status);
              }
              const pageItems = source.getItems(body);
              items.push(...pageItems);
              if (source.pagePath) {
                if (!body || typeof body !== 'object' || !('total' in body) || typeof body.total !== 'number' || !Number.isFinite(body.total)) {
                  throw new Error('The service returned invalid pagination data.');
                }
                total = body.total;
                if (pageItems.length === 0 && items.length < total) throw new Error('The service returned incomplete update data.');
              } else total = items.length;
              page += 1;
            } while (source.pagePath && items.length < total);
            const lastSeenValue = readAt[source.key];
            const parsedLastSeen = lastSeenValue ? new Date(lastSeenValue).getTime() : Number.NaN;
            if (!Number.isFinite(parsedLastSeen)) throw new Error('The update read time is invalid.');
            const lastSeen = parsedLastSeen;
            const count = items.filter(item => {
              const changedAt = Math.max(...source.dateFields.map(field => {
                const value = item[field];
                if (typeof value !== 'string') return 0;
                const timestamp = new Date(value).getTime();
                return Number.isFinite(timestamp) ? timestamp : 0;
              }));
              return changedAt > lastSeen;
            }).length;
            results.push([source.key, { count, failed: false }]);
          } catch (cause) {
            if (reportUpdateCheckFailure(source.key, cause)) unavailable.add(source.key);
            results.push([source.key, { count: 0, failed: true }]);
          }
        }
        if (active) setCardUpdates(Object.fromEntries(results));
      } catch (cause) {
        if (reportUpdateCheckFailure('the dashboard (update status)', cause)) unavailable.add('client-updates');
        if (active) setCardUpdates(allFailed());
      } finally {
        loading = false;
      }
    };
    const startDelay = window.setTimeout(() => void loadCardUpdates(), 3000);
    const timer = window.setInterval(() => void loadCardUpdates(), 60_000);
    window.addEventListener('focus', loadCardUpdates);
    window.addEventListener('aipt-client-dashboard-update-read', loadCardUpdates);
    return () => {
      active = false;
      window.clearTimeout(startDelay);
      window.clearInterval(timer);
      window.removeEventListener('focus', loadCardUpdates);
      window.removeEventListener('aipt-client-dashboard-update-read', loadCardUpdates);
    };
  }, []);
  useEffect(() => {
    const controller = new AbortController();
    const loadTutorials = async () => {
      try {
        const response = await fetchSupabaseFunction('video-tutorials?client=true', { signal: controller.signal });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error('Unable to load tutorials.');
        if (!body || !Array.isArray(body.data)) throw new Error('The tutorials service returned invalid data.');
        if (!controller.signal.aborted) setTutorials(Object.fromEntries(body.data.map((item: TutorialLink) => [item.card_key, item])));
      } catch (cause) {
        if (controller.signal.aborted) return;
        console.error('Could not load client dashboard tutorials:', cause);
        setTutorials({});
        setTutorialsFailed(true);
      } finally {
        if (!controller.signal.aborted) setTutorialsLoaded(true);
      }
    };
    const loadCardSettings = async () => {
      try {
        const response = await fetchSupabaseFunction('video-tutorials?availability=true', { signal: controller.signal });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error('Unable to load dashboard card settings.');
        if (!body || !Array.isArray(body.data)) throw new Error('The dashboard cards service returned invalid data.');
        if (!controller.signal.aborted) {
          setAvailability(Object.fromEntries(body.data.map((item: CardAvailability) => [item.card_key, item.is_available])));
          setComingSoon(Object.fromEntries(body.data.map((item: CardAvailability) => [item.card_key, item.coming_soon])));
        }
      } catch (cause) {
        if (controller.signal.aborted) return;
        console.error('Could not load client dashboard card availability:', cause);
        setCardSettingsFailed(true);
      } finally {
        if (!controller.signal.aborted) setCardSettingsLoaded(true);
      }
    };
    void Promise.all([loadTutorials(), loadCardSettings()]);
    return () => controller.abort();
  }, []);
  const translatedLabels: Record<string, Record<DashboardLanguage, string>> = {
    'schedule-of-fees': { en: 'Schedule of Fees', ar: 'جدول الرسوم', zh: '费用表' },
    quotations: { en: 'Quotation', ar: 'عرض سعر', zh: '报价' },
    requirements: { en: 'Requirements', ar: 'المتطلبات', zh: '所需材料' },
    statements: { en: 'Statements', ar: 'الكشوفات', zh: '账单' },
    poa: { en: 'POA', ar: 'التوكيل', zh: '授权书' },
    projects: { en: 'Your Work', ar: 'أعمالك', zh: '您的项目' },
    notifications: { en: 'Notifications', ar: 'الإشعارات', zh: '通知' },
    doa: { en: 'DOA', ar: 'سند التنازل', zh: '转让契约' },
  };
  const uiLabels = {
    en: { tutorial: 'Tutorial', chat: 'Chat Us', dashboard: 'Client dashboard', dashboardTitle: 'Client Dashboard', dashboardSubtitle: 'Dashboard services', services: 'Dashboard services', servicesCount: 'services', totalServices: 'Total services', availableServices: 'Available', comingSoonCount: 'Coming soon', newUpdatesCount: 'New updates', watch: 'Watch', unavailable: 'unavailable', notAssigned: 'not assigned', loading: 'loading', newUpdates: 'new updates', updatesUnavailable: 'Updates unavailable', comingSoon: 'Coming soon' },
    ar: { tutorial: 'شرح', chat: 'تواصل معنا', dashboard: 'لوحة العميل', dashboardTitle: 'لوحة العميل', dashboardSubtitle: 'خدمات لوحة التحكم', services: 'خدمات لوحة التحكم', servicesCount: 'خدمات', totalServices: 'إجمالي الخدمات', availableServices: 'متاح', comingSoonCount: 'قريباً', newUpdatesCount: 'تحديثات جديدة', watch: 'شاهد', unavailable: 'غير متاح', notAssigned: 'غير مخصص', loading: 'جارٍ التحميل', newUpdates: 'تحديثات جديدة', updatesUnavailable: 'التحديثات غير متاحة', comingSoon: 'قريباً' },
    zh: { tutorial: '教程', chat: '联系客服', dashboard: '客户仪表板', dashboardTitle: '客户仪表板', dashboardSubtitle: '仪表板服务', services: '仪表板服务', servicesCount: '项服务', totalServices: '服务总数', availableServices: '可用', comingSoonCount: '即将推出', newUpdatesCount: '最新更新', watch: '观看', unavailable: '不可用', notAssigned: '未分配', loading: '加载中', newUpdates: '条新更新', updatesUnavailable: '更新不可用', comingSoon: '即将推出' },
  }[language];
  const tutorialStatus = !tutorialsLoaded ? uiLabels.loading : tutorialsFailed ? uiLabels.unavailable : uiLabels.notAssigned;
  const cardSettingsReady = cardSettingsLoaded && !cardSettingsFailed;
  return <section className="client-home" aria-label={uiLabels.dashboard}>
    <nav className="client-home-grid" aria-label={uiLabels.services}>
      {destinations.map(({ key, label, href }) => {
        const comingSoonForCard = comingSoon[key] === true;
        const lockedByAvailability = availability[key] === false;
        const lockedBySetting = lockedByAvailability || comingSoonForCard;
        const cardDisabled = !cardSettingsLoaded || cardSettingsFailed || lockedBySetting;
        const showComingSoon = cardSettingsLoaded && !cardSettingsFailed && lockedBySetting;
        return <div className="client-home-card-wrap" key={key}>
        <div className="client-home-tile-header">
          {tutorials[key]?.url ? <button type="button" className="client-home-tutorial-link" onClick={() => setActiveTutorial(tutorials[key])} title={tutorials[key].title} aria-label={`${uiLabels.watch} ${tutorials[key].title} ${uiLabels.tutorial} ${translatedLabels[key]?.[language] || displayLabels[key] || label}`}>
            <span>{uiLabels.tutorial}</span>
          </button> : <span className="client-home-tutorial-link is-unavailable" aria-label={`${translatedLabels[key]?.[language] || displayLabels[key] || label} ${uiLabels.tutorial}: ${tutorialStatus}`}>
            <span>{uiLabels.tutorial}</span>
            {!tutorialsLoaded && <ClientBoxLoader size="small" />}
          </span>}
          {cardUpdates[key]?.count > 0 && <span className="client-home-update-bell" role="status" title={`${cardUpdates[key].count} ${uiLabels.newUpdates}`} aria-label={`${cardUpdates[key].count} ${uiLabels.newUpdates}`}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" /><path d="M10 21h4" /></svg>
            <b aria-hidden="true">{cardUpdates[key].count > 99 ? '99+' : cardUpdates[key].count}</b>
          </span>}
        </div>
        {cardDisabled ? <button type="button" className="client-home-card is-disabled" disabled aria-disabled="true" aria-label={`${translatedLabels[key]?.[language] || displayLabels[key] || label}: ${showComingSoon ? uiLabels.comingSoon : uiLabels.unavailable}`} title={showComingSoon ? uiLabels.comingSoon : uiLabels.unavailable}>
          <span className="client-home-card-label" lang={language}>{translatedLabels[key]?.[language] || displayLabels[key] || label}</span>
          {!cardSettingsLoaded && <ClientBoxLoader inCard />}
        </button> : <Link href={href} className="client-home-card" aria-label={translatedLabels[key]?.[language] || displayLabels[key] || label}>
          <span className="client-home-card-label" lang={language}>{translatedLabels[key]?.[language] || displayLabels[key] || label}</span>
        </Link>}
        <button type="button" className={`client-home-chat${cardDisabled ? ' is-coming-soon' : ''}`} aria-label={`${uiLabels.chat}${cardDisabled ? `: ${showComingSoon ? uiLabels.comingSoon : uiLabels.unavailable}` : `: ${translatedLabels[key]?.[language] || label}`}`} disabled={cardDisabled} onClick={() => setSupportContext(translatedLabels[key]?.[language] || displayLabels[key] || label)}>
          <span className="client-home-chat-bubble" aria-hidden="true" />
          <span>{uiLabels.chat}</span>
          {showComingSoon && <span className="client-home-coming-soon-inline" role="status">{uiLabels.comingSoon}</span>}
        </button>
        </div>;
      })}
    </nav>
    {activeTutorial && <div className="client-home-tutorial-backdrop" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) setActiveTutorial(null); }}>
      <section className="client-home-tutorial-dialog" role="dialog" aria-modal="true" aria-labelledby="client-home-tutorial-title">
        <header>
          <img className="client-home-tutorial-logo" src={clientLogoSrc(language)} alt="AIP&T" />
          <div className="client-home-tutorial-heading"><span>{uiLabels.tutorial}</span><h2 id="client-home-tutorial-title">{activeTutorial.title}</h2></div>
          <button type="button" onClick={() => setActiveTutorial(null)} aria-label="Close tutorial video">×</button>
        </header>
        <div className="client-home-tutorial-player">
          <video src={activeTutorial.url} controls autoPlay playsInline preload="metadata">
            Your browser does not support video playback.
          </video>
        </div>
      </section>
    </div>}
    {supportContext && <ClientDashboardSupportChat context={supportContext} language={language} onClose={() => setSupportContext(null)} />}
  </section>;
}
