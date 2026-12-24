-- Run this SQL in Supabase Dashboard -> SQL Editor
-- Creates Bannlai Series user & preference tables with RLS enabled so
-- password hashes are only accessible from the server (service_role or direct Postgres connection).

CREATE TABLE IF NOT EXISTS public.app_users (
  id BIGSERIAL PRIMARY KEY,
  email TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  is_banned BOOLEAN NOT NULL DEFAULT false,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS public.app_user_prefs (
  user_id BIGINT PRIMARY KEY REFERENCES public.app_users(id) ON DELETE CASCADE,
  fav_json JSONB NOT NULL DEFAULT '[]'::jsonb,
  hist_json JSONB NOT NULL DEFAULT '[]'::jsonb,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

ALTER TABLE public.app_users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.app_user_prefs ENABLE ROW LEVEL SECURITY;

-- Explicitly block direct anon/authenticated access (server uses service_role key or DATABASE_URL).
DROP POLICY IF EXISTS "deny_public_app_users" ON public.app_users;
CREATE POLICY "deny_public_app_users" ON public.app_users
  FOR ALL TO anon, authenticated USING (false) WITH CHECK (false);

DROP POLICY IF EXISTS "deny_public_app_user_prefs" ON public.app_user_prefs;
CREATE POLICY "deny_public_app_user_prefs" ON public.app_user_prefs
  FOR ALL TO anon, authenticated USING (false) WITH CHECK (false);
