# Témoignages et portraits — 11 décembre 2026

## Résultat

- Route `/temoignages` et version `/en/temoignages`, accessibles dans le menu et le pied de page.
- Accueil : les trois premiers témoignages visibles, avec résumé, portrait et lien vers le témoignage complet.
- Page dédiée : quatre retours de formation, grille de deux colonnes sur ordinateur, une colonne jusqu’à 650 px.
- Portraits authentiques extraits de la vidéo fournie, sans génération de visage : Assita à 0 s, Amenan à 66,68 s, Anoh à 133,34 s, Mandji à 166,68 s. Recadrage carré 320 × 320, affichage à 88–112 px.
- Noms confirmés avec la liste des participantes et limités à trois éléments. Les textes restent les reformulations fidèles déjà validées ; aucune réussite de recrutement n’est inventée.
- Témoignages entre guillemets, sans mention publique de la vidéo ou de la reformulation. Alpha Touré n’est pas présenté comme participant indépendant.
- Back-office : nom, contexte FR/EN, résumé FR/EN, texte complet FR/EN, ordre, visibilité, mention fictive, mention de reformulation et ajout/remplacement/retrait du portrait.
- Les images téléversées sont limitées à JPG/PNG/WebP, 2 Mo, dimensions contrôlées. Authentification et CSRF requis ; SVG et chemins externes refusés.

## Déploiement

La migration `supabase/testimonial-portraits.sql` a été appliquée à `urorvrgyxjbtivirtbpm`. La fonction `ari-site` version 3 est active, avec authentification RSA existante conservée et compatibilité avec l’ancien éditeur. Les nouveaux champs des quatre témoignages ont été renseignés en base. Les inscriptions aux formations et le parcours de candidature n’ont pas été modifiés par cette mise à jour.

**Les fichiers de présentation ne sont pas encore publiés sur Hostinger.** L’interface du navigateur connecté n’a pas répondu. Aucun workflow de déploiement Hostinger n’est configuré dans ce dépôt.

Pour publier, sauvegarder les fichiers existants puis copier les fichiers suivants à la racine publique en conservant les sous-dossiers :

- `index.html`
- `assets/site.js` et `assets/site-20261123-sirexe.js`
- `assets/ari-community.js` et `assets/ari-community.css`
- les quatre fichiers `assets/testimonials/*.webp`
- `admin/temoignages.php`, `admin/testimonial-photos.php` et `admin/community.css`
- `uploads/testimonials/.htaccess`

Le compte PHP doit pouvoir écrire dans `uploads/testimonials`. La migration et la fonction ne nécessitent pas de seconde application. Après publication : vérifier `/temoignages`, `/en/temoignages`, l’accueil, les quatre portraits, la navigation et l’éditeur connecté. L’index référence les nouveaux scripts/CSS avec `v=20261211-2`.

## Vérifications réalisées

- Syntaxe PHP et JavaScript, import du handler TypeScript, `git diff --check`.
- `node --experimental-strip-types tests/testimonial-handler.mts` : authentification requise, chemins de portraits refusés, sauvegarde des champs, compatibilité avec ancien éditeur, lecture des seuls témoignages visibles et retrait de photo.
- Tests HTTP locaux isolés : connexion, refus CSRF, refus SVG, ajout de portrait, persistance des champs, affichage/masquage, remplacement du texte et retrait du portrait.
- Tests d’interface Chromium headless : accueil, page dédiée FR et EN à 320, 390, 768, 1024, 1100, 1280 et 1440 px. Trois cartes sur l’accueil, quatre sur la page dédiée ; portraits chargés ; aucun chevauchement image/texte ni débordement horizontal ; liens vers les ancres vérifiés.
- Contrôle visuel des captures 390 et 1440 px après la fin des animations.
- Éditeur testé à 390 px, y compris téléversement et retrait d’image.

Le stockage de test PHP était un fichier local isolé, sans accès en écriture à la production. Le contrôle automatique a refusé l’activation d’une clé d’administration de test en production ; aucune clé de test n’a été ajoutée. La persistance des champs dans la base réelle est vérifiée par lecture SQL et via le point d’accès public ; le parcours d’édition complet en production reste à vérifier après déploiement Hostinger.

## Ajustement éditorial demandé

Les mentions de provenance vidéo ont été retirées de la présentation publique et des noms en base. Les retours complets ont été développés à partir de la transcription existante, sans ajout de résultat de recrutement, et les extraits de l’accueil restent plus courts. Le premier retour reste proportionné à son intervention de 19 secondes. Les guillemets sont ajoutés par l’affichage, en français comme en anglais.
