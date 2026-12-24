import { createClient } from '@supabase/supabase-js';

export function getSupabaseConfig(env = process.env) {
  const url = (
    env.SUPABASE_URL ||
    env.NEXT_PUBLIC_SUPABASE_URL ||
    (typeof env.DATABASE_URL === 'string' && /^https:\/\/[a-z0-9-]+\.supabase\.co\/?$/i.test(env.DATABASE_URL.trim())
      ? env.DATABASE_URL.trim()
      : '')
  ).replace(/\/$/, '');

  const serviceKey = (env.SUPABASE_SERVICE_ROLE_KEY || '').trim();
  const publishableKey = (
    env.SUPABASE_PUBLISHABLE_KEY ||
    env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY ||
    env.SUPABASE_ANON_KEY ||
    ''
  ).trim();

  return {
    url,
    serviceKey,
    publishableKey,
    configured: Boolean(url && (serviceKey || publishableKey)),
  };
}

export function createServerSupabaseClient({ requireServiceRole = false } = {}) {
  const cfg = getSupabaseConfig();
  const key = requireServiceRole ? cfg.serviceKey : (cfg.serviceKey || cfg.publishableKey);
  if (!cfg.url || !key) return null;
  return createClient(cfg.url, key, {
    auth: {
      persistSession: false,
      autoRefreshToken: false,
    },
  });
}

export const supabase = createServerSupabaseClient({ requireServiceRole: false });
