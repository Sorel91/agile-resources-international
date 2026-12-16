# Candidatures : notifications et reprise des e-mails

## Fonctionnement

Le formulaire public enregistre la candidature et les octets du CV dans une même ligne privée. Une notification texte simple est ensuite adressée à contact@agileresources-intl.com, avec uniquement un lien vers le back-office connecté. Aucun CV ni aucune coordonnée du candidat ne figure dans cette alerte. Un échec d’envoi ne transforme jamais un dépôt enregistré en erreur.

Une table privée de notifications assure la réservation de l’envoi et évite une nouvelle alerte lors du renvoi du même formulaire. Les échecs restent en attente et sont retentés lors d’une consultation de Candidatures, après au moins une minute, dans la limite de dix tentatives. La réservation expire au bout de cinq minutes si le processus est interrompu. Comme tout envoi SMTP, une interruption après acceptation par le transport mais avant confirmation en base peut laisser un résultat incertain.

## Reprise

L’inventaire de la boîte contact a identifié 37 messages avec CV : 36 issus de l’ancien formulaire et un envoi direct. Le contrôle des fichiers a identifié 35 CV distincts valides, un envoi en double avec le même contenu et un fichier vide remplacé dans un envoi ultérieur du même candidat.

Les candidatures importées conservent leur date de réception d’origine, le nom saisi, le nom du fichier et une provenance interne. La table privée `ari_candidate_import_sources` conserve le texte original, l’identifiant du message, le dossier de messagerie, le condensat SHA-256 et le rattachement au dossier importé. Les messages en double et l’envoi invalide sont rattachés à leur dossier valide. Les e-mails d’origine ne sont ni déplacés ni supprimés. Aucune alerte individuelle n’est déclenchée pour l’historique.

Les archives ne prouvent pas une date exacte de consentement : `consent_at` est nul pour les imports et la version est indiquée comme non consignée dans l’e-mail historique. Les nouveaux dépôts continuent à exiger l’accord dans le formulaire. Trois découpages nom/prénom ambigus sont signalés pour vérification avec la saisie originale ; aucune orthographe d’origine n’est perdue.

## Mise en service et contrôles

Appliquer dans l’ordre les migrations `candidate-mail-import.sql`, `candidate-notifications.sql` et `candidate-search-provenance.sql`, puis déployer la fonction `ari-site`. Les fichiers Hostinger nécessaires sont `candidate-application.php`, `admin/candidate-notifications.php` et `admin/candidatures.php`. L’en-tête public `X-ARI-Candidate-Version: 20261211-3` permet de vérifier la publication du formulaire sans exposer d’information privée.

Tests : `tests/candidate-notifications.php` vérifie le destinataire, le lien, l’absence de CV, les nouvelles tentatives et les échecs non bloquants. `tests/candidate-notifications.sql` vérifie la réservation atomique, la nouvelle tentative après échec, l’absence de renvoi après succès et les permissions, dans une transaction annulée.

Après reprise, vérifier le nombre de dossiers, tous les SHA-256, les filtres, les dates, la lecture réservée à l’équipe et l’absence d’alertes pour les imports. Le contrôle du dépôt public avec un CV fictif et celui de l’alerte doivent être effectués après la publication Hostinger ; retirer ensuite le dossier fictif, tout en conservant son compte rendu de test sans données réelles.

## Résultat vérifié en production le 11 décembre 2026

- Fonction `ari-site` version 4 active ; publication Hostinger confirmée par l’en-tête `20261211-3` et par le parcours public.
- 35 candidatures importées à partir de 37 messages, avec 35 dates d’origine et 35 CV vérifiés par SHA-256. Les 37 messages sources sont rattachés aux dossiers ; les copies de CV dans la table de préparation ont été effacées.
- Un doublon exact a été rattaché au dossier initial ; l’envoi avec fichier vide a été rattaché à l’envoi valide ultérieur du même candidat.
- 35 téléchargements réels depuis le back-office connecté ont été contrôlés : les 35 fichiers sont identiques aux pièces jointes récupérées. La session native à code temporaire a été fermée et son cookie local supprimé.
- Les filtres nom/prénom et date d’origine ont été vérifiés via le back-office en ligne. Le rendu de la liste réelle a été contrôlé à 320, 390 et 1440 px, sans débordement horizontal.
- Un dépôt fictif puis le renvoi du même formulaire ont produit une seule candidature et une seule notification reçue dans la boîte contact, sans pièce jointe et sans coordonnées de candidat. La réservation en base indique une tentative acceptée. Le dossier fictif a ensuite été supprimé.
- Les accès anonymes aux téléchargements redirigent vers la connexion et ne renvoient aucune pièce jointe. Les droits de lecture directs sur les tables privées restent refusés aux rôles publics.
- Aucune notification individuelle n’a été créée pour les imports. Les e-mails d’origine n’ont pas été déplacés ni supprimés.
- Trois découpages nom/prénom restent signalés pour vérification dans le back-office, avec la saisie d’origine affichée.

## Filtre expertise — 16 décembre 2026

La rubrique Candidatures propose une recherche partielle par expertise, insensible à la casse, cumulable avec nom, prénom et dates. Le champ est conservé dans la pagination et effacé par Réinitialiser. La recherche est appliquée en base avant la limite de 50 dossiers. Appliquer `supabase/candidate-search-expertise.sql` puis déployer `ari-site` avant de publier `admin/candidatures.php`. La fonction v2 reste disponible pour la compatibilité ; la v3 reste réservée au rôle serveur.
