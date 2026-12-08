-- Independent from training registrations. CV bytes and metadata are inserted atomically.
create table public.ari_candidate_applications (
  id bigint generated always as identity primary key,
  first_name varchar(80) not null check(length(first_name)>0),
  last_name varchar(80) not null check(length(last_name)>0),
  email varchar(254) not null,
  phone varchar(40) not null default '',
  expertise varchar(180) not null default '',
  message varchar(4000) not null default '',
  cv_base64 text not null check(length(cv_base64) between 8 and 6990508),
  cv_extension varchar(4) not null check(cv_extension in ('pdf','doc','docx')),
  cv_mime varchar(100) not null,
  submission_key uuid not null unique,
  consent_version varchar(64) not null,
  consent_at timestamptz not null default now(),
  created_at timestamptz not null default now()
);
create index on public.ari_candidate_applications(created_at desc,id desc);
create table public.ari_site_nonces (
  key_id text not null references public.ari_training_admin_keys(key_id),
  nonce text not null check(nonce ~ '^[a-f0-9]{32}$'),
  created_at timestamptz not null default now(),
  primary key(key_id,nonce)
);
create index on public.ari_site_nonces(created_at);
create table public.ari_site_rate_limits (
  fingerprint text primary key check(fingerprint ~ '^[a-f0-9]{64}$'),
  window_start timestamptz not null default now(),
  attempts integer not null default 1
);
create table public.ari_testimonials (
  id bigint generated always as identity primary key,
  label varchar(120) not null,
  quote_fr varchar(1200) not null,
  quote_en varchar(1200) not null default '',
  is_fictional boolean not null default true,
  visible boolean not null default true,
  sort_order integer not null default 0 check(sort_order between 0 and 999),
  updated_at timestamptz not null default now()
);
alter table public.ari_candidate_applications enable row level security;
alter table public.ari_site_nonces enable row level security;
alter table public.ari_site_rate_limits enable row level security;
alter table public.ari_testimonials enable row level security;
revoke all on public.ari_candidate_applications,public.ari_site_nonces,public.ari_site_rate_limits,public.ari_testimonials from public,anon,authenticated;
grant all on public.ari_candidate_applications,public.ari_site_nonces,public.ari_site_rate_limits,public.ari_testimonials to service_role;
grant usage,select on sequence public.ari_candidate_applications_id_seq,public.ari_testimonials_id_seq to service_role;

create function public.ari_candidate_search(p_last text default '',p_first text default '',p_from date default null,p_to date default null,p_offset integer default 0)
returns table(id bigint,first_name text,last_name text,email text,phone text,expertise text,message text,cv_extension text,created_at timestamptz)
language sql stable security invoker set search_path=''
as $$
  select c.id,c.first_name::text,c.last_name::text,c.email::text,c.phone::text,c.expertise::text,c.message::text,c.cv_extension::text,c.created_at
  from public.ari_candidate_applications c
  where (p_last='' or position(lower(p_last) in lower(c.last_name))>0)
  and (p_first='' or position(lower(p_first) in lower(c.first_name))>0)
  and (p_from is null or c.created_at >= p_from::timestamp at time zone 'UTC')
  and (p_to is null or c.created_at < (p_to+1)::timestamp at time zone 'UTC')
  order by c.created_at desc,c.id desc limit 50 offset greatest(p_offset,0)
$$;
revoke all on function public.ari_candidate_search(text,text,date,date,integer) from public,anon,authenticated;
grant execute on function public.ari_candidate_search(text,text,date,date,integer) to service_role;

create function public.ari_site_rate_limit(p_fingerprint text) returns boolean
language plpgsql security invoker set search_path='' as $$
declare n integer;
begin
  delete from public.ari_site_rate_limits where window_start < now()-interval '1 hour';
  insert into public.ari_site_rate_limits as r(fingerprint) values(p_fingerprint)
  on conflict(fingerprint) do update set
    attempts=case when r.window_start < now()-interval '10 minutes' then 1 else r.attempts+1 end,
    window_start=case when r.window_start < now()-interval '10 minutes' then now() else r.window_start end
  returning attempts into n;
  return n<=30;
end $$;
revoke all on function public.ari_site_rate_limit(text) from public,anon,authenticated;
grant execute on function public.ari_site_rate_limit(text) to service_role;

insert into public.ari_testimonials(label,quote_fr,quote_en,sort_order) values
('Profil candidat — exemple fictif','L’accompagnement m’a aidé à clarifier mon projet et à mieux présenter mes compétences.','The support helped me clarify my career goals and present my skills more clearly.',10),
('Profil entreprise — exemple fictif','Un interlocuteur à l’écoute de nos besoins et une démarche structurée pour définir les profils recherchés.','An attentive point of contact and a structured approach to defining the profiles we needed.',20),
('Profil formation — exemple fictif','Des échanges concrets et des conseils utiles pour préparer les prochaines étapes de mon parcours.','Practical discussions and useful advice to prepare for the next steps in my career.',30);
