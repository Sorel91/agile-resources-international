# Inscriptions UAMSAT — Bamako

Les boutons de l’accueil et de la page formation ouvrent le formulaire public existant, rattaché à `uamsat-bamako-2026`. Il collecte nom, prénom, e-mail, ville, pays de résidence, domaine de formation, CV PDF et consentement. Le traitement conserve CSRF, contrôle d’origine, limites d’envoi, signature serveur et stockage privé des CV.

La même base `ari_training_events` / `ari_training_registrations` et le même bucket privé `ari-training-cvs` sont utilisés. L’événement d’Abidjan reste distinct. L’unicité des adresses e-mail est propre à chaque session. Le back-office propose un sélecteur de session ; recherche, statuts, export CSV et téléchargement du CV suivent la session choisie.

La limite historique de 35 inscriptions reste attachée à Abidjan. Aucune capacité n’ayant été annoncée pour Bamako, les nouvelles inscriptions UAMSAT sont enregistrées « À traiter », sans limite de capacité inventée. L’accès aux données demeure réservé à l’équipe ARI connectée.

Déployer dans l’ordre : migration `supabase/training-multiple-events.sql`, fonction `training-admin`, puis fichiers Hostinger et contenu public compilé. Les requêtes anciennes sans session explicite continuent de cibler la formation d’Abidjan.
