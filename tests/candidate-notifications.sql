begin;
do $$
declare v_id bigint; v_count integer;
begin
  insert into public.ari_candidate_applications(first_name,last_name,email,cv_base64,cv_extension,cv_mime,submission_key,consent_version)
  values('Test ARI','Notifications fictives','qa-notifications@example.invalid',encode(convert_to('%PDF-','UTF8'),'base64'),'pdf','application/pdf',gen_random_uuid(),'qa-rollback') returning id into v_id;
  assert exists(select 1 from public.ari_candidate_notifications where candidate_id=v_id),'outbox missing';
  select count(*) into v_count from public.ari_candidate_notification_claim(v_id,repeat('a',32));assert v_count=1,'first claim failed';
  select count(*) into v_count from public.ari_candidate_notification_claim(v_id,repeat('b',32));assert v_count=0,'concurrent duplicate claim';
  assert public.ari_candidate_notification_result(v_id,repeat('a',32),false),'failure result missing';
  assert exists(select 1 from public.ari_candidate_notifications where candidate_id=v_id and sent_at is null and last_error='mail_transport_failed'),'failure not pending';
  update public.ari_candidate_notifications set next_attempt_at=now()-interval '1 minute' where candidate_id=v_id;
  select count(*) into v_count from public.ari_candidate_notification_claim(v_id,repeat('b',32));assert v_count=1,'retry failed';
  assert public.ari_candidate_notification_result(v_id,repeat('b',32),true),'success missing';
  select count(*) into v_count from public.ari_candidate_notification_claim(v_id,repeat('c',32));assert v_count=0,'sent notification claimed again';
  assert not has_table_privilege('anon','public.ari_candidate_applications','SELECT'),'anonymous applications access';
  assert not has_table_privilege('authenticated','public.ari_candidate_import_sources','SELECT'),'untrusted imports access';
  assert not has_table_privilege('anon','public.ari_candidate_notifications','SELECT'),'anonymous notification access';
end $$;
rollback;
