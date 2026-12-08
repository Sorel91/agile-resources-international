# Candidatures et témoignages — 8 décembre 2026

## Parcours
- Le formulaire `/candidats` / `/en/candidats` utilise `/candidate-application.php` (nom et prénom distincts, consentement, CV PDF/DOC/DOCX de 5 Mio maximum).
- Le dossier et le CV encodé sont insérés ensemble dans `ari_candidate_applications` (PostgreSQL Supabase). Aucun CV n’est envoyé par e-mail.
- `/contact.php` redirige les anciens formulaires de candidature mis en cache vers le nouveau formulaire ; les autres demandes restent envoyées comme avant.
- `/admin/candidatures.php` réutilise la connexion ARI. Liste, coordonnées, message et téléchargement ne sont disponibles qu’après authentification. Filtres nom/prénom et dates UTC inclusives, pagination de 50 dossiers.
- `/admin/temoignages.php` permet l’ajout, la modification/remplacement, le tri et le masquage. Les exemples sont identifiés par `is_fictional`; le navigateur ajoute systématiquement la mention explicite correspondante. Aucun nom de client réel n’est utilisé dans les exemples.
- L’accueil charge uniquement les témoignages visibles via `/testimonials.php`. Ce point public ne démarre aucune session administrateur et ne renvoie aucune candidature.

## Isolation des formations
Aucun fichier de traitement de formation, aucune table de participants, aucune fonction/triggers de formation et aucun CV de formation n’est modifié. La nouvelle fonction `ari-site` vérifie les signatures du serveur Hostinger au moyen du registre de clés publiques existant, mais utilise ses propres nonces et limites de débit. Elle exige le champ `scope: ari-site-v1`.

## Confidentialité
RLS activée et droits retirés à `PUBLIC`, `anon`, `authenticated` sur les quatre nouvelles tables. Seul le service serveur signe les requêtes. Les CV n’ont pas d’URL publique. Les téléchargements PHP exigent une session ARI et sont renvoyés comme pièces jointes avec `no-store` et `nosniff`. L’administration échappe les textes et protège les modifications par CSRF. Les textes publics sont insérés avec `textContent`.

## Publication
1. Migration `supabase/candidates-testimonials.sql` et fonction `supabase/functions/ari-site` sur le projet existant (déjà déployées pendant l’intervention).
2. Installer sur Hostinger les nouveaux PHP `candidate-application.php`, `testimonials.php`, `admin/site-store.php`, `admin/candidatures.php`, `admin/temoignages.php`, `admin/community.css` ; vérifier PHP cURL, OpenSSL, Fileinfo et ZipArchive pour DOCX.
3. Publier `assets/ari-community.js`, `assets/ari-community.css`, les deux copies `assets/site*.js`, puis `admin/index.php`, `contact.php` et `index.html`. Conserver absolument le dossier privé existant et sa clé, ainsi que les données et réglages du site.
4. Ne jamais publier les fixtures de test, sessions, mots de passe QA ou clés locales. L’archive de publication ne comprend que les fichiers applicatifs modifiés.
5. Tester sur le domaine réel après connexion Hostinger : le dépôt dans GitHub ne prouve pas une publication Hostinger.

## Tests
- `php -l` sur tous les nouveaux PHP et fichiers PHP modifiés ; `node --check` sur les JS modifiés.
- `php tests/training-integration.php` et `node --experimental-strip-types tests/training-supabase.mts` pour la non-régression des formations.
- `tests/community-http.py` : test HTTP complet sur une copie locale uniquement, avec une clé QA autorisée temporairement et un mot de passe administrateur fictif. CSRF, PDF invalide, dépôt, répétition sans doublon, accès anonyme refusé, filtres, téléchargement vérifié par SHA-256, modification/visibilité/masquage des témoignages et continuité de la session.
- Inspection visuelle navigateur : ordinateur et cadres mobiles de 390 pixels pour le formulaire, les témoignages et l’administration. Les fixtures et la clé QA sont supprimées/désactivées après les essais.
