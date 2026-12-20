import { PHASE_DEVELOPMENT_SERVER } from 'next/constants.js';

/** Production Supabase project. `next dev` must never talk to it (local testing uses the local Docker stack). */
const PRODUCTION_SUPABASE_REF = 'davupzevvsngppcrynoj';

/**
 * Dev-only guard: refuses to start `next dev` when the Supabase URL is the production project.
 * Builds and the deployed app are not affected. Deliberate override: ALLOW_PRODUCTION_SUPABASE_IN_DEV=1.
 */
function refuseProductionSupabaseInDev() {
  const url = process.env.NEXT_PUBLIC_SUPABASE_URL ?? '';
  if (!url.includes(PRODUCTION_SUPABASE_REF) || process.env.ALLOW_PRODUCTION_SUPABASE_IN_DEV === '1') return;
  throw new Error(
    'next dev is pointed at the PRODUCTION Supabase project. Use the local stack '
    + '(C:\\aipt-local: supabase start, then switch-env.mjs local) or set ALLOW_PRODUCTION_SUPABASE_IN_DEV=1 on purpose.',
  );
}

/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  outputFileTracingRoot: process.cwd(),
  distDir: process.env.AIPT_NEXT_DIST_DIR || '.next',
  async headers() {
    return [{
      source: '/images/:path*',
      headers: [{ key: 'Cache-Control', value: 'public, max-age=86400, stale-while-revalidate=604800' }],
    }, {
      source: '/fonts/:path*',
      headers: [{ key: 'Cache-Control', value: 'public, max-age=31536000, immutable' }],
    }, {
      source: '/_next/static/:path*',
      headers: [{ key: 'Cache-Control', value: 'public, max-age=31536000, immutable' }],
    }, {
      source: '/:path*',
      headers: [{ key: 'X-Content-Type-Options', value: 'nosniff' }],
    }];
  },
};
export default function config(phase) {
  if (phase === PHASE_DEVELOPMENT_SERVER) refuseProductionSupabaseInDev();
  return nextConfig;
}
