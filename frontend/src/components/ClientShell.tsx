'use client';

import dynamic from 'next/dynamic';
import { usePathname, useRouter } from 'next/navigation';
import Link from 'next/link';
import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../lib/supabase/browser';
import AccountMenu from './AccountMenu';
import ClientDashboardLanguageSelector, { clientLogoSrc, isDashboardLanguage } from './ClientDashboardLanguageSelector';
import type { DashboardLanguage } from './ClientDashboardLanguageSelector';
import DeviceApprovalBanner from './DeviceApprovalBanner';
import { clearClientCompanyCache, readClientCompany, writeClientCompany } from '../lib/client-company-cache';
import { LARAVEL_SESSION_ENDED } from '../lib/auth/laravel-session';

const ClientAutoTranslator = dynamic(() => import('./ClientAutoTranslator'), { ssr: false });

const ClientIdentity = createContext({ name: 'Client', email: '' });
export const useClientIdentity = () => useContext(ClientIdentity);
type ClientShellText = { welcome: string; back: string; controls: string; checking: string; denied: string; rights: string; service: string; customerService: string; logout: string; update: string; password: string };
const shellTranslations: Record<DashboardLanguage, ClientShellText> = {
  en: { welcome: 'Welcome,', back: 'Back to dashboard', controls: 'Dashboard controls', checking: 'Checking client access...', denied: 'Client access is required.', rights: 'AIP&T All rights reserved', service: 'Technical Support Services', customerService: 'Customer Service', logout: 'Logout', update: 'Update client information', password: 'Update password' },
  ar: { welcome: 'مرحباً،', back: 'العودة إلى لوحة التحكم', controls: 'عناصر التحكم في لوحة المعلومات', checking: 'جارٍ التحقق من وصول العميل...', denied: 'يلزم الوصول كعميل.', rights: 'AIP&T جميع الحقوق محفوظة', service: 'خدمات الدعم الفني', customerService: 'خدمة العملاء', logout: 'تسجيل الخروج', update: 'تحديث معلومات العميل', password: 'تحديث كلمة المرور' },
  zh: { welcome: '欢迎，', back: '返回仪表板', controls: '仪表板控制', checking: '正在检查客户访问权限...', denied: '需要客户访问权限。', rights: 'AIP&T 保留所有权利', service: '技术支持服务', customerService: '客户服务', logout: '退出登录', update: '更新客户信息', password: '更新密码' },
};
const readableDashboardRoutes: Record<string, string> = {
  '/client-dashboard/schedule-of-fees': 'schedule-of-fees',
  '/client-dashboard/quotations': 'quotations',
  '/client-dashboard/requirements': 'requirements',
  '/client-dashboard/statements': 'statements',
  '/client-dashboard/poa': 'poa',
  '/client-dashboard/projects': 'projects',
  '/client-dashboard/notifications': 'notifications',
  '/client-dashboard/doa': 'doa',
};
type CardRouteGate = { pathname: string; state: 'checking' | 'allowed' | 'blocked' };

// Welcome name = company_name from the signed-in client's own Laravel portal record (server-verified route).
// Never blocks; falls back to the existing name. Returns 'ended' when a Laravel-login session was revoked.
async function loadCompanyName(userId: string, setCompanyName: (value: string) => void): Promise<'ok' | 'ended'> {
  try {
    const response = await fetch('/api/client/laravel-profile', { cache: 'no-store' });
    if (response.status === 401) {
      const body = await response.json().catch(() => ({}));
      writeClientCompany(userId, '');
      setCompanyName('');
      return body?.code === LARAVEL_SESSION_ENDED ? 'ended' : 'ok';
    }
    if (!response.ok) return 'ok';
    const body = await response.json().catch(() => ({}));
    const value = typeof body?.data?.company_name === 'string' ? body.data.company_name.trim() : '';
    writeClientCompany(userId, value);
    setCompanyName(value);
  } catch {
    // Laravel unreachable: keep the cached or fallback name.
  }
  return 'ok';
}

export default function ClientShell({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const shellRef = useRef<HTMLDivElement>(null);
  const [name, setName] = useState('Client');
  const [companyName, setCompanyName] = useState('');
  const [email, setEmail] = useState('');
  const [userId, setUserId] = useState('');
  const [accessState, setAccessState] = useState<'checking' | 'allowed' | 'denied'>(() => {
    if (typeof window !== 'undefined' && window.sessionStorage.getItem('aipt-client-access-ok') === '1') return 'allowed';
    return 'checking';
  });
  const [language, setLanguage] = useState<DashboardLanguage>('en');
  const [railCollapsed, setRailCollapsed] = useState(false);
  const [cardRouteGate, setCardRouteGate] = useState<CardRouteGate>({ pathname: '', state: 'checking' });

  useEffect(() => {
    const supabase = getSupabaseBrowserClient();
    if (!supabase) return;
    // Show the cached company name at once (local session read, no network); verified below.
    void supabase.auth.getSession().then(({ data }) => {
      const cached = data.session?.user.id ? readClientCompany(data.session.user.id) : '';
      if (cached) setCompanyName(cached);
    });
    void supabase.auth.getUser().then(async ({ data }) => {
      if (!data.user) { clearClientCompanyCache(); setCompanyName(''); router.replace('/login'); return; }
      setName(data.user.user_metadata?.full_name || data.user.email?.split('@')[0] || 'Client');
      setEmail(data.user.email || '');
      setUserId(data.user.id);
      const { data: profile } = await supabase.from('profiles').select('role,client_id,status').eq('id', data.user.id).maybeSingle();
      const { data: client } = profile?.client_id ? await supabase.from('clients').select('email').eq('id', profile.client_id).is('deleted_at', null).maybeSingle() : { data: null };
      const authenticatedEmail = (data.user.email || '').trim().toLowerCase();
      const linkedEmail = (client?.email || '').trim().toLowerCase();
      const role = String(profile?.role || '').toLowerCase();
      const status = String(profile?.status || '').toLowerCase();
      if (role !== 'client' || status !== 'active' || !profile?.client_id || !authenticatedEmail || linkedEmail !== authenticatedEmail) {
        setAccessState('denied');
        setCompanyName('');
        clearClientCompanyCache();
        window.sessionStorage.removeItem('aipt-client-access-ok');
        await fetch('/api/auth/laravel-logout', { method: 'POST' }).catch(() => undefined);
        await supabase.auth.signOut();
        window.sessionStorage.setItem('aipt-auth-message', 'This account is not approved or its registered client email is not correctly linked.');
        router.replace('/login');
        return;
      }
      window.sessionStorage.setItem('aipt-client-access-ok', '1');
      setAccessState('allowed');
      if (await loadCompanyName(data.user.id, setCompanyName) === 'ended') {
        // Laravel token revoked/expired for a Laravel-login session: end the session (same as middleware expiry).
        clearClientCompanyCache();
        window.sessionStorage.removeItem('aipt-client-access-ok');
        await fetch('/api/auth/laravel-logout', { method: 'POST' }).catch(() => undefined);
        await supabase.auth.signOut({ scope: 'local' }); // this device only, same as middleware expiry
        router.replace('/login?session_expired=1');
      }
    });
  }, [router]);

  useEffect(() => {
    const saved = window.localStorage.getItem('aipt-client-dashboard-language');
    if (isDashboardLanguage(saved)) setLanguage(saved);
    const handleLanguageChange = (event: Event) => {
      const code = (event as CustomEvent<unknown>).detail;
      if (isDashboardLanguage(code)) setLanguage(code);
    };
    window.addEventListener('aipt-client-dashboard-language-change', handleLanguageChange);
    return () => window.removeEventListener('aipt-client-dashboard-language-change', handleLanguageChange);
  }, []);

  useEffect(() => {
    const category = readableDashboardRoutes[pathname];
    if (accessState !== 'allowed' || !category) return;
    const warnedKey = 'aipt-client-updates-warning';
    const markRead = async () => {
      try {
        const supabase = getSupabaseBrowserClient();
        const session = (await supabase?.auth.getSession())?.data.session;
        if (!session) throw new Error('Please sign in to update read status.');
        const response = await fetchSupabaseFunction('client-updates', {
          method: 'POST',
          headers: { Authorization: `Bearer ${session.access_token}`, 'Content-Type': 'application/json' },
          body: JSON.stringify({ category }),
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.error || 'Unable to update read status.');
        window.dispatchEvent(new CustomEvent('aipt-client-dashboard-update-read', { detail: category }));
      } catch (cause) {
        if (!window.sessionStorage.getItem(warnedKey)) {
          window.sessionStorage.setItem(warnedKey, '1');
          console.warn('Could not save the client dashboard read status:', cause);
        }
      }
    };
    void markRead();
  }, [pathname, accessState]);

  useEffect(() => {
    const cardKey = readableDashboardRoutes[pathname];
    if (accessState !== 'allowed' || !cardKey) return;
    const controller = new AbortController();
    setCardRouteGate({ pathname, state: 'checking' });
    const checkRoute = async () => {
      try {
        const response = await fetchSupabaseFunction('video-tutorials?availability=true', { signal: controller.signal });
        if (!response.ok) throw new Error('Could not verify dashboard card availability.');
        const body = await response.json();
        const settings = Array.isArray(body.data) ? body.data.find((item: { card_key?: string }) => item.card_key === cardKey) : null;
        const blocked = !settings || settings.is_available === false || settings.coming_soon === true;
        if (controller.signal.aborted) return;
        setCardRouteGate({ pathname, state: blocked ? 'blocked' : 'allowed' });
        if (blocked) router.replace('/client-dashboard');
      } catch {
        if (!controller.signal.aborted) {
          setCardRouteGate({ pathname, state: 'blocked' });
          router.replace('/client-dashboard');
        }
      }
    };
    void checkRoute();
    return () => controller.abort();
  }, [pathname, accessState, router]);

  const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || 'CL';
  const goBack = () => router.push('/client-dashboard');
  const shellText = shellTranslations[language];
  return <ClientIdentity.Provider value={{ name, email }}>
    {userId && <DeviceApprovalBanner userId={userId} />}
    <div className="client-app-shell client-home-shell" ref={shellRef}>
      {accessState === 'allowed' && <ClientAutoTranslator rootRef={shellRef} language={language} />}
      <header className="client-home-header" dir="ltr">
        <Link className="client-home-brand" href="/client-dashboard" aria-label="AIP&T home">
          <img className="client-home-brand-logo" src={clientLogoSrc(language)} alt="AIP&T" />
        </Link>
        <h1 className="client-home-welcome" dir={language === 'ar' ? 'rtl' : 'ltr'}><span>{shellText.welcome}</span><strong key={companyName ? 'company' : 'name'} data-no-translate={companyName ? '' : undefined}>{companyName || name}</strong></h1>
        <div className="client-home-account">
          <ClientDashboardLanguageSelector />
          <Link href="/client-dashboard/customer-service" className="client-home-service-btn" aria-label={shellText.customerService}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>
            <span>{shellText.customerService}</span>
          </Link>
          <span className="client-home-header-divider" aria-hidden="true" />
          <AccountMenu
            name={name}
            email={email}
            initials={initials}
            updateHref="/client-dashboard/settings"
            className="client-home-account-menu"
            passwordFirst
            updateLabel={shellText.update}
            passwordLabel={shellText.password}
            signOutLabel={shellText.logout}
          />
        </div>
      </header>
      <div className="client-home-layout">
        <aside className={`client-home-rail${railCollapsed && pathname === '/client-dashboard' ? ' is-collapsed' : ''}`} aria-label="Client navigation">
          <button className="client-home-rail-button client-home-dashboard-back" type="button" aria-label={pathname !== '/client-dashboard' ? shellText.back : (railCollapsed ? 'Expand dashboard navigation' : 'Collapse dashboard navigation')} title={pathname !== '/client-dashboard' ? shellText.back : (railCollapsed ? 'Expand dashboard navigation' : 'Collapse dashboard navigation')} onClick={() => { if (pathname !== '/client-dashboard') { setRailCollapsed(true); router.push('/client-dashboard'); } else setRailCollapsed(value => !value); }}>
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M19 12H5m7-7-7 7 7 7" /></svg>
          </button>
        </aside>
        <main className="client-main client-home-content">
          {accessState === 'checking' && <section className="client-access-state">{shellText.checking}</section>}
          {accessState === 'denied' && <section className="client-access-state client-error">{shellText.denied}</section>}
          {accessState === 'allowed' && (!readableDashboardRoutes[pathname] || (cardRouteGate.pathname === pathname && cardRouteGate.state === 'allowed')) && children}
          {accessState === 'allowed' && readableDashboardRoutes[pathname] && (cardRouteGate.pathname !== pathname || cardRouteGate.state === 'checking') && <section className="client-access-state">Checking dashboard card availability...</section>}
        </main>
      </div>
      <footer className="client-home-footer">
        <span>{shellText.rights}</span>
        <span>{shellText.service}</span>
      </footer>
    </div>
  </ClientIdentity.Provider>;
}

