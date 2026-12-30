# Atelier UAMSAT × ARI — Bamako

Page publique : `/formations/techniques-recherche-emploi-bamako`, avec une version anglaise sous `/en`.

La navigation Formations regroupe le catalogue existant et cet atelier. Un encart compact sur l’accueil et un lien dans le catalogue mènent à la page complète. La page reprend la composition de l’affiche fournie : bandeau de partenaires, grand titre jaune et blanc sur fond bleu, trois publics, portrait et présentation d’Alpha Touré, trois cartes de programme, bandeau de date rouge, réservations jaunes et signature bleue. Les textes sont du HTML lisible ; l’affiche entière n’est pas utilisée comme illustration dans la page. Le logo UAMSAT provient d’une vue cadrée de l’image fournie, le portrait et le logo ARI des ressources existantes du site.

Informations tirées de l’affiche : techniques de recherche d’emploi en 2027 ; lundi 28 décembre 2026, 9 h–12 h, UAMSAT à Bamako ; participation gratuite sur réservation auprès du secrétariat de l’UAMSAT ou au +223 76 07 59 84. Alpha Touré est présenté comme président d’ARI, expert international en capital humain, avec plus de 25 ans d’expérience. Public : étudiants en phase terminale, diplômés sans emploi et personnes en recherche d’emploi. Programme : réseau professionnel ; CV, LinkedIn et pitch ; entretien.

La page affiche une date de session explicite et ne présente pas l’atelier comme une session future. Le formulaire d’inscription en ligne est rattaché à la session UAMSAT/Bamako dans la base des formations existante.

Le contenu est compilé avec les autres pages publiques pour rester accessible sans JavaScript et en Markdown. Le sitemap et `llms.txt` incluent la nouvelle page ; l’aperçu de partage utilise l’affiche de l’atelier.

L’inscription en ligne est disponible depuis l’accueil et la page dédiée. Le formulaire utilise la même base de formations que la session d’Abidjan, avec un rattachement distinct à UAMSAT/Bamako. Voir `docs/uamsat-registration.md`.

## Report au 2 janvier 2027

À la demande de l’utilisateur, la session est reprogrammée au samedi 2 janvier 2027, toujours de 9 h à 12 h à l’UAMSAT de Bamako. L’identifiant et la clé interne de la session sont conservés pour garder les inscriptions rattachées. La date est actualisée sur l’accueil, la page, le formulaire, les descriptions et l’aperçu de partage. L’affiche d’origine reste utilisée uniquement pour le logo UAMSAT ; le nouvel aperçu est rendu depuis la page à jour. La mise à jour de la date en base est consignée dans `supabase/training-uamsat-january-date.sql`.

## Mise en avant sur l’accueil

L’encart de la formation est la première section de l’accueil, immédiatement sous le menu et avant la présentation générale. Un fond bleu, une date mise en évidence et un bouton jaune « S’inscrire à la formation » rendent le parcours distinct du dépôt de candidature. Le bouton ouvre le formulaire existant de la session UAMSAT/Bamako. Les versions française et anglaise ont été vérifiées sur petit mobile, mobile, tablette et ordinateur, avec le bouton visible dans le premier écran.
