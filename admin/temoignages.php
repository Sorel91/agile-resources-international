<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if(!ari_is_authenticated()){header('Location: /admin/',true,303);exit;}
require __DIR__.'/site-store.php';
$e='ari_escape';$error='';$rows=[];$draft=null;$notice=(string)($_SESSION['testimonial_notice']??'');unset($_SESSION['testimonial_notice']);
try {
    $db=ari_site_db();
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!ari_valid_csrf((string)($_POST['csrf']??'')))throw new InvalidArgumentException('La session a expiré. Rechargez la page.');
        $draft=['id'=>(int)($_POST['id']??0),'label'=>(string)($_POST['label']??''),'quote_fr'=>(string)($_POST['quote_fr']??''),'quote_en'=>(string)($_POST['quote_en']??''),'is_fictional'=>isset($_POST['is_fictional']),'visible'=>isset($_POST['visible']),'sort_order'=>(int)($_POST['sort_order']??0)];
        $db->request(array_merge($draft,['action'=>'testimonial_save']));
        $_SESSION['testimonial_notice']='Témoignage enregistré. La visibilité choisie sera appliquée sur le site.';
        header('Location: /admin/temoignages.php',true,303);exit;
    }
} catch(Throwable $ex){$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Enregistrement indisponible. Réessayez ; vos modifications sont conservées ci-dessous.';}
try {$rows=ari_site_db()->request(['action'=>'testimonials_list']);}catch(Throwable $ex){$error=$error?:'Les témoignages sont temporairement indisponibles.';}
if($draft){$rows=array_values(array_filter($rows,static fn($r)=>(int)$r['id']!==$draft['id']));array_unshift($rows,$draft);}
if(!$draft||$draft['id']!==0)$rows[]=['id'=>0,'label'=>'','quote_fr'=>'','quote_en'=>'','is_fictional'=>true,'visible'=>false,'sort_order'=>30];
?>
<!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Témoignages — ARI</title><link rel="stylesheet" href="/admin/admin.css?v=20261120-2"><link rel="stylesheet" href="/admin/community.css?v=20261208-1"></head><body>
<header class="topbar"><img src="/assets/logo-ari.webp" alt="ARI"><strong>Témoignages</strong><nav><a href="/admin/">Personnalisation</a><a href="/admin/formations.php">Formations</a><a href="/admin/candidatures.php">Candidatures</a><a href="/admin/logout.php">Déconnexion</a></nav></header>
<main class="shell"><h1>Témoignages</h1><p>Modifiez ou remplacez les textes, puis choisissez s’ils sont visibles sur l’accueil. Les exemples sont clairement signalés comme fictifs.</p>
<?php if($notice):?><p class="notice" role="status"><?= $e($notice) ?></p><?php endif;?><?php if($error):?><p class="notice error" role="alert"><?= $e($error) ?></p><?php endif;?>
<?php foreach($rows as $row):?><section class="panel testimonial-editor"><h2><?= $row['id']?'Modifier le témoignage n°'.(int)$row['id']:'Ajouter un témoignage' ?></h2>
<form method="post"><input type="hidden" name="csrf" value="<?= $e(ari_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<p class="field"><label>Profil ou attribution<input name="label" maxlength="120" required value="<?= $e((string)$row['label']) ?>"></label></p>
<p class="field"><label>Texte français<textarea name="quote_fr" maxlength="1200" rows="4" required><?= $e((string)$row['quote_fr']) ?></textarea></label></p>
<p class="field"><label>Texte anglais (facultatif)<textarea name="quote_en" maxlength="1200" rows="4"><?= $e((string)$row['quote_en']) ?></textarea></label></p>
<p class="field"><label>Ordre d’affichage<input type="number" name="sort_order" min="0" max="999" value="<?= (int)$row['sort_order'] ?>"></label></p>
<label class="community-checkbox"><input type="checkbox" name="is_fictional" <?= $row['is_fictional']?'checked':'' ?>> Exemple fictif — ne pas décocher avant son remplacement par un témoignage réel validé.</label>
<label class="community-checkbox"><input type="checkbox" name="visible" <?= $row['visible']?'checked':'' ?>> Visible sur le site (décochez pour masquer)</label>
<button class="button" type="submit">Enregistrer</button></form></section><?php endforeach;?></main></body></html>
