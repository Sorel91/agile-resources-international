alter table public.ari_training_events drop constraint ari_training_events_id_check;
alter table public.ari_training_events add constraint ari_training_events_id_check check(id>0);
alter table public.ari_training_events add column slug varchar(80), add column registration_limit integer default 35 check(registration_limit is null or registration_limit>0);
update public.ari_training_events set slug='carriere-abidjan-2026' where id=1;
alter table public.ari_training_events alter column slug set not null;
alter table public.ari_training_events add constraint ari_training_events_slug_key unique(slug);
insert into public.ari_training_events(id,slug,title,event_date,start_time,duration_minutes,location,format_mode,registration_limit)
values(2,'uamsat-bamako-2026','Techniques de recherche d’emploi en 2027 — UAMSAT × ARI','2026-12-28','09:00',180,'UAMSAT, Bamako, Mali','single',null);
create or replace function public.ari_training_assign_queue() returns trigger
language plpgsql security invoker set search_path=''
as $$
declare position bigint; max_registrations integer;
begin
 update public.ari_training_events set registration_count=registration_count+1
 where id=new.event_id returning registration_count,registration_limit into position,max_registrations;
 if position is null then raise exception 'Unknown training event'; end if;
 new.status:=case when max_registrations is not null and position>max_registrations then 'waitlist' else 'pending' end;
 return new;
end $$;
revoke all on function public.ari_training_assign_queue() from public,anon,authenticated;
grant execute on function public.ari_training_assign_queue() to service_role;
create function public.ari_training_search_event(p_event_id integer,p_query text default '',p_status text default '',p_offset integer default 0)
returns setof public.ari_training_registrations
language sql stable security invoker set search_path=''
as $$
 select r.* from public.ari_training_registrations r
 where r.event_id=p_event_id and (p_status='' or r.status=p_status)
 and (p_query='' or position(lower(p_query) in lower(r.full_name||' '||r.email||' '||r.city||' '||r.residence_country||' '||r.education_domain))>0)
 order by r.created_at,r.id limit 500 offset greatest(p_offset,0)
$$;
revoke all on function public.ari_training_search_event(integer,text,text,integer) from public,anon,authenticated;
grant execute on function public.ari_training_search_event(integer,text,text,integer) to service_role;
