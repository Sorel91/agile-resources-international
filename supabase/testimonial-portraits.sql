-- Additive migration: existing testimonials remain compatible with the previous site.
alter table public.ari_testimonials
  add column if not exists photo_path varchar(200) not null default '',
  add column if not exists context_fr varchar(180) not null default '',
  add column if not exists context_en varchar(180) not null default '',
  add column if not exists summary_fr varchar(400) not null default '',
  add column if not exists summary_en varchar(400) not null default '',
  add column if not exists video_reformulated boolean not null default false;
alter table public.ari_testimonials add constraint ari_testimonials_photo_path
  check (photo_path = '' or photo_path ~ '^/(assets/testimonials/[a-z0-9-]+\.webp|uploads/testimonials/[a-f0-9]{32}\.(jpg|png|webp))$');
