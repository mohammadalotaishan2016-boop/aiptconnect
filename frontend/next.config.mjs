import fs from 'node:fs';
import path from 'node:path';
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

/** True while the process with this id is running. */
function isProcessRunning(pid) {
  try {
    process.kill(pid, 0);
    return true;
  } catch (error) {
    return error.code === 'EPERM';
  }
}

/**
 * Dev-only guard: one `next dev` per build folder. Two servers writing the same folder break each other's files
 * ("Cannot read properties of undefined (reading 'call')"). The first server writes `<distDir>.lock` with its
 * process id; a later server refuses to start while that process is running. Next.js loads this file in the dev
 * server and in its helper processes, so the lock owner and its direct child processes are let through.
 * A stale lock (owner stopped or was force-closed) is replaced.
 */
function claimDevBuildFolder(distDir) {
  const lockFile = `${path.resolve(process.cwd(), distDir)}.lock`;
  const lockName = path.basename(lockFile);
  let owner = NaN;
  try {
    owner = Number.parseInt(fs.readFileSync(lockFile, 'utf8'), 10);
  } catch {
    // No lock yet.
  }
  if (owner === process.pid || owner === process.ppid) return;
  if (Number.isInteger(owner) && isProcessRunning(owner)) {
    throw new Error(
      `Another next dev is already using ${distDir} (process ${owner}). Stop it first, or open that server instead. `
      + 'Running two at once breaks the build ("Cannot read properties of undefined (reading \'call\')"). '
      + `If no other dev server is running, delete frontend/${lockName} and start again.`,
    );
  }
  fs.writeFileSync(lockFile, String(process.pid));
  process.once('exit', () => {
    try {
      if (fs.readFileSync(lockFile, 'utf8') === String(process.pid)) fs.unlinkSync(lockFile);
    } catch {
      // Already removed.
    }
  });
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
  if (phase === PHASE_DEVELOPMENT_SERVER) {
    refuseProductionSupabaseInDev();
    claimDevBuildFolder(nextConfig.distDir);
    // Dev only: no year-long cache for built files. Dev file names do not change between builds, so a browser would
    // keep old code after a rebuild or restart ("Cannot read properties of undefined (reading 'call')").
    return {
      ...nextConfig,
      headers: async () => (await nextConfig.headers()).filter((rule) => rule.source !== '/_next/static/:path*'),
    };
  }
  return nextConfig;
}
