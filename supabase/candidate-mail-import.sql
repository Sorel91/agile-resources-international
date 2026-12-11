-- Private provenance for legacy applications. No training table is changed.
alter table public.ari_candidate_applications
  add column if not exists source_type text not null default 'site' check(source_type in ('site','mail_import')),
  add column if not exists source_key text unique,
  add column if not exists full_name_original text not null default '',
  add column if not exists cv_original_name text not null default '',
  add column if not exists imported_at timestamptz;
-- Legacy messages do not prove an exact consent timestamp; do not fabricate one.
alter table public.ari_candidate_applications alter column consent_at drop not null;
create table public.ari_candidate_import_sources (
  source_key text primary key,
  mailbox text not null,
  folder text not null,
  message_uid bigint not null,
  message_id text not null,
  received_at timestamptz not null,
  payload jsonb not null,
  cv_sha256 text not null check(cv_sha256 ~ '^[a-f0-9]{64}$'),
  cv_base64 text not null default '',
  status text not null default 'staged' check(status in ('staged','imported','duplicate','invalid')),
  candidate_id bigint references public.ari_candidate_applications(id) on delete set null,
  issue text not null default '',
  imported_at timestamptz
);
alter table public.ari_candidate_import_sources enable row level security;
revoke all on public.ari_candidate_import_sources from public,anon,authenticated;
grant all on public.ari_candidate_import_sources to service_role;
