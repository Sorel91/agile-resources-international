-- Private keyword search; retain v2 for safe deployment compatibility.
create function public.ari_candidate_search_v3(p_last text default '',p_first text default '',p_from date default null,p_to date default null,p_offset integer default 0,p_expertise text default '')
returns table(id bigint,first_name text,last_name text,email text,phone text,expertise text,message text,cv_extension text,created_at timestamptz,source_type text,full_name_original text,cv_original_name text,name_needs_review boolean)
language sql stable security invoker set search_path=''
as $$
  select c.id,c.first_name::text,c.last_name::text,c.email::text,c.phone::text,c.expertise::text,c.message::text,c.cv_extension::text,c.created_at,c.source_type,c.full_name_original,c.cv_original_name,coalesce((s.payload#>>'{name_needs_review}')::boolean,false)
  from public.ari_candidate_applications c
  left join public.ari_candidate_import_sources s on s.source_key=c.source_key
  where (p_last='' or position(lower(p_last) in lower(c.last_name))>0)
  and (p_first='' or position(lower(p_first) in lower(c.first_name))>0)
  and (p_expertise='' or position(lower(p_expertise) in lower(c.expertise))>0)
  and (p_from is null or c.created_at >= p_from::timestamp at time zone 'UTC')
  and (p_to is null or c.created_at < (p_to+1)::timestamp at time zone 'UTC')
  order by c.created_at desc,c.id desc limit 50 offset greatest(p_offset,0)
$$;
revoke all on function public.ari_candidate_search_v3(text,text,date,date,integer,text) from public,anon,authenticated;
grant execute on function public.ari_candidate_search_v3(text,text,date,date,integer,text) to service_role;

