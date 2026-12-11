-- One-off batch reviewed on 2026-12-11: 37 messages, 35 distinct valid CVs.
-- Payloads must be staged privately, classified, and checksummed before this transaction.
begin;
do $$
begin
 assert (select count(*) from public.ari_candidate_import_sources where mailbox='contact@agileresources-intl.com' and status='staged' and payload->>'classification'='imported')=35,'Unexpected batch size';
 assert not exists(select 1 from public.ari_candidate_import_sources where mailbox='contact@agileresources-intl.com' and status='staged' and payload->>'classification'='imported' and
  (octet_length(decode(cv_base64,'base64')) not between 5 and 5242880 or encode(sha256(decode(cv_base64,'base64')),'hex')<>cv_sha256)),'CV checksum or size mismatch';
end $$;
insert into public.ari_candidate_applications(first_name,last_name,email,phone,expertise,message,cv_base64,cv_extension,cv_mime,submission_key,consent_version,consent_at,created_at,source_type,source_key,full_name_original,cv_original_name,imported_at)
select payload#>>'{record,first_name}',payload#>>'{record,last_name}',payload#>>'{record,email}',payload#>>'{record,phone}',payload#>>'{record,expertise}',payload#>>'{record,message}',cv_base64,payload#>>'{record,cv_extension}',payload#>>'{record,cv_mime}',(payload->>'submission_key')::uuid,'not-recorded-in-legacy-email',null,received_at,'mail_import',source_key,payload#>>'{record,full_name_original}',payload#>>'{record,cv_original_name}',now()
from public.ari_candidate_import_sources
where mailbox='contact@agileresources-intl.com' and status='staged' and payload->>'classification'='imported'
on conflict(source_key) do nothing;
update public.ari_candidate_import_sources s set candidate_id=c.id,status=s.payload->>'classification',imported_at=now(),
 issue=case when s.payload->>'classification'='duplicate' then 'Doublon exact : même candidat et même CV ; envoi original conservé.' else s.issue end
from public.ari_candidate_applications c
where s.mailbox='contact@agileresources-intl.com' and s.status='staged' and c.source_key=s.payload->>'canonical_key';
do $$
begin
 assert (select count(*) from public.ari_candidate_import_sources where mailbox='contact@agileresources-intl.com' and candidate_id is not null)=37,'Missing source link';
 assert (select count(*) from public.ari_candidate_applications c join public.ari_candidate_import_sources s on s.source_key=c.source_key where s.mailbox='contact@agileresources-intl.com' and encode(sha256(decode(c.cv_base64,'base64')),'hex')=s.cv_sha256)=35,'Imported CV verification failed';
end $$;
-- Do not retain a second copy of the CV in staging after successful verification.
update public.ari_candidate_import_sources set cv_base64='' where mailbox='contact@agileresources-intl.com' and status in ('imported','duplicate','invalid') and candidate_id is not null;
commit;
select status,count(*) as messages from public.ari_candidate_import_sources group by status order by status;
