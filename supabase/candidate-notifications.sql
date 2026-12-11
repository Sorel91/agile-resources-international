-- Outbox: a notification failure never rolls back the application and CV.
create table public.ari_candidate_notifications (
  candidate_id bigint primary key references public.ari_candidate_applications(id) on delete cascade,
  created_at timestamptz not null default now(),
  sent_at timestamptz,
  attempts integer not null default 0,
  claim_token text,
  claimed_until timestamptz,
  next_attempt_at timestamptz not null default now(),
  last_error text
);
alter table public.ari_candidate_notifications enable row level security;
revoke all on public.ari_candidate_notifications from public,anon,authenticated;
grant all on public.ari_candidate_notifications to service_role;
create function public.ari_candidate_enqueue_notification() returns trigger
language plpgsql security invoker set search_path='' as $$
begin
  if new.source_type='site' then
    insert into public.ari_candidate_notifications(candidate_id) values(new.id) on conflict do nothing;
  end if;
  return new;
end $$;
create trigger ari_candidate_notification_created after insert on public.ari_candidate_applications
for each row execute function public.ari_candidate_enqueue_notification();
create function public.ari_candidate_notification_claim(p_id bigint,p_token text)
returns table(candidate_id bigint) language sql volatile security invoker set search_path='' as $$
  update public.ari_candidate_notifications n
  set claim_token=p_token,claimed_until=now()+interval '5 minutes',attempts=attempts+1
  where n.candidate_id=p_id and p_token ~ '^[a-f0-9]{32}$' and sent_at is null
    and (claimed_until is null or claimed_until<now()) and next_attempt_at<=now() and attempts<10
  returning n.candidate_id;
$$;
create function public.ari_candidate_notification_result(p_id bigint,p_token text,p_sent boolean)
returns boolean language plpgsql security invoker set search_path='' as $$
begin
  update public.ari_candidate_notifications set sent_at=case when p_sent then now() else null end,
    claimed_until=null,claim_token=null,next_attempt_at=now()+interval '1 minute',
    last_error=case when p_sent then null else 'mail_transport_failed' end
  where candidate_id=p_id and claim_token=p_token and sent_at is null;
  return found;
end $$;
revoke all on function public.ari_candidate_enqueue_notification() from public,anon,authenticated;
revoke all on function public.ari_candidate_notification_claim(bigint,text) from public,anon,authenticated;
revoke all on function public.ari_candidate_notification_result(bigint,text,boolean) from public,anon,authenticated;
grant execute on function public.ari_candidate_enqueue_notification() to service_role;
grant execute on function public.ari_candidate_notification_claim(bigint,text) to service_role;
grant execute on function public.ari_candidate_notification_result(bigint,text,boolean) to service_role;
