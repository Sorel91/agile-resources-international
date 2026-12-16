<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('X-ARI-Candidate-Filters-Version: 20261216-1');
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if(!ari_is_authenticated()){header('Location: /admin/',true,303);exit;}
require __DIR__.'/site-store.php';
require __DIR__.'/candidate-notifications.php';
$e='ari_escape';$error='';$rows=[];
$filters=[];
foreach(['last_name'=>80,'first_name'=>80,'expertise'=>180,'date_from'=>10,'date_to'=>10] as $k=>$max)$filters[$k]=substr(trim(is_string($_GET[$k]??null)?$_GET[$k]:''),0,$max);
$page=max(0,(int)($_GET['page']??0));
try {
    $db=ari_site_db();
    if(isset($_GET['cv'])){
        $id=filter_var($_GET['cv'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)throw new InvalidArgumentException('CV introuvable.');
        $cv=$db->request(['action'=>'candidate_cv','id'=>$id]);
        $bytes=base64_decode((string)($cv['base64']??''),true);
        $types=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $ext=(string)($cv['extension']??'');
        if($bytes===false||strlen($bytes)>5*1024*1024||!isset($types[$ext]))throw new RuntimeException('CV invalide.');
        header('Content-Type: '.$types[$ext]);header('Content-Disposition: attachment; filename="cv-candidature-'.$id.'.'.$ext.'"');header('Content-Length: '.strlen($bytes));
        echo $bytes;exit;
    }
    ari_candidate_retry_notifications(static fn(array $p): array => $db->request($p));
    $rows=$db->request(array_merge($filters,['action'=>'candidate_list','offset'=>$page*50]));
} catch(Throwable $ex){
    if(isset($_GET['cv'])){http_response_code(404);exit('CV indisponible.');}
    $error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Les candidatures sont temporairement indisponibles. Réessayez plus tard.';
}
?>
<!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Candidatures — ARI</title>
<link rel="stylesheet" href="/admin/admin.css?v=20261120-2"><link rel="stylesheet" href="/admin/community.css?v=20261208-1"></head><body>
<header class="topbar"><img src="/assets/logo-ari.webp" alt="ARI"><strong>Candidatures</strong><nav><a href="/admin/">Personnalisation</a><a href="/admin/formations.php">Formations</a><a href="/admin/temoignages.php">Témoignages</a><a href="/admin/logout.php">Déconnexion</a></nav></header>
<main class="shell"><div class="intro"><div><h1>Candidatures</h1><p>Dossiers et CV confidentiels, réservés à l’équipe ARI connectée.</p></div></div>
<?php if($error):?><p class="notice error" role="alert"><?= $e($error) ?></p><?php endif;?>
<section class="panel"><h2>Rechercher une candidature</h2><form method="get" class="community-filters">
<p class="field"><label for="last_name">Nom</label><input id="last_name" name="last_name" maxlength="80" value="<?= $e($filters['last_name']) ?>"></p>
<p class="field"><label for="first_name">Prénom</label><input id="first_name" name="first_name" maxlength="80" value="<?= $e($filters['first_name']) ?>"></p>
<p class="field"><label for="expertise">Expertise</label><input id="expertise" name="expertise" maxlength="180" placeholder="Ex. : finance, mine, informatique" value="<?= $e($filters['expertise']) ?>"></p>
<p class="field"><label for="date_from">Soumise à partir du (UTC)</label><input type="date" id="date_from" name="date_from" value="<?= $e($filters['date_from']) ?>"></p>
<p class="field"><label for="date_to">Jusqu’au (inclus, UTC)</label><input type="date" id="date_to" name="date_to" value="<?= $e($filters['date_to']) ?>"></p>
<button class="button">Filtrer</button><a href="/admin/candidatures.php">Réinitialiser</a></form></section>
<section aria-label="Résultats" class="application-results">
<?php if(!$error&&!$rows):?><p class="panel">Aucune candidature pour ces filtres.</p><?php endif;?>
<?php foreach($rows as $row):?><article class="panel application-card">
<h2><?= $e((string)$row['first_name'].' '.(string)$row['last_name']) ?></h2>
<?php if(($row['source_type']??'')==='mail_import'):?><p class="application-origin">Import depuis la boîte contact · Date d’origine conservée</p><?php endif;?>
<?php if(!empty($row['name_needs_review'])):?><p class="notice">Nom et prénom à vérifier — saisie d’origine : <?= $e((string)($row['full_name_original']??'')) ?></p><?php endif;?>
<p><strong>Date de soumission :</strong> <?= $e(gmdate('d/m/Y H:i',strtotime((string)$row['created_at']))) ?> UTC</p>
<dl><div><dt>E-mail</dt><dd><?= $e((string)$row['email']) ?></dd></div><div><dt>Téléphone</dt><dd><?= $e((string)$row['phone']) ?></dd></div><div><dt>Expertise</dt><dd><?= $e((string)$row['expertise']) ?></dd></div></dl>
<?php if($row['message']!==''):?><details><summary>Lire le message</summary><p class="application-message"><?= $e((string)$row['message']) ?></p></details><?php endif;?>
<a class="button secondary" href="?cv=<?= (int)$row['id'] ?>">Télécharger le CV (<?= $e(strtoupper((string)$row['cv_extension'])) ?>)</a>
</article><?php endforeach;?></section>
<nav class="community-pagination" aria-label="Pagination">
<?php if($page>0):?><a href="?<?= $e(http_build_query(array_merge($filters,['page'=>$page-1]))) ?>">Page précédente</a><?php endif;?>
<span>Page <?= $page+1 ?></span>
<?php if(count($rows)===50):?><a href="?<?= $e(http_build_query(array_merge($filters,['page'=>$page+1]))) ?>">Page suivante</a><?php endif;?></nav>
</main></body></html>
