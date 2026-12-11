<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if(!ari_is_authenticated()){header('Location: /admin/',true,303);exit;}
require __DIR__.'/site-store.php';
require __DIR__.'/testimonial-photos.php';
$newPhoto='';
$e='ari_escape';$error='';$rows=[];$draft=null;$notice=(string)($_SESSION['testimonial_notice']??'');unset($_SESSION['testimonial_notice']);
try {
    $db=ari_site_db();
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!ari_valid_csrf((string)($_POST['csrf']??'')))throw new InvalidArgumentException('La session a expiré. Rechargez la page.');
        $draft=['id'=>(int)($_POST['id']??0),'label'=>(string)($_POST['label']??''),'quote_fr'=>(string)($_POST['quote_fr']??''),'quote_en'=>(string)($_POST['quote_en']??''),'is_fictional'=>isset($_POST['is_fictional']),'visible'=>isset($_POST['visible']),'sort_order'=>(int)($_POST['sort_order']??0),
            'photo_path'=>(string)($_POST['photo_path']??''),'context_fr'=>(string)($_POST['context_fr']??''),'context_en'=>(string)($_POST['context_en']??''),
            'summary_fr'=>(string)($_POST['summary_fr']??''),'summary_en'=>(string)($_POST['summary_en']??''),'video_reformulated'=>isset($_POST['video_reformulated'])];
        if(!ari_testimonial_photo_path($draft['photo_path']))throw new InvalidArgumentException('Portrait invalide.');
        if(isset($_POST['remove_photo']))$draft['photo_path']='';
        if(($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $newPhoto=ari_testimonial_photo($_FILES['photo']);$draft['photo_path']=$newPhoto;
        }
        $db->request(array_merge($draft,['action'=>'testimonial_save']));
        $_SESSION['testimonial_notice']='Témoignage enregistré. La visibilité choisie sera appliquée sur le site.';
        header('Location: /admin/temoignages.php',true,303);exit;
    }
} catch(Throwable $ex){if($newPhoto){@unlink(dirname(__DIR__).$newPhoto);$draft['photo_path']=(string)($_POST['photo_path']??'');}$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Enregistrement indisponible. Réessayez ; vos modifications sont conservées ci-dessous.';}
try {$rows=ari_site_db()->request(['action'=>'testimonials_list']);}catch(Throwable $ex){$error=$error?:'Les témoignages sont temporairement indisponibles.';}
if($draft){$rows=array_values(array_filter($rows,static fn($r)=>(int)$r['id']!==$draft['id']));array_unshift($rows,$draft);}
if(!$draft||$draft['id']!==0)$rows[]=['id'=>0,'label'=>'','quote_fr'=>'','quote_en'=>'','is_fictional'=>true,'visible'=>false,'sort_order'=>30,'photo_path'=>'','context_fr'=>'','context_en'=>'','summary_fr'=>'','summary_en'=>'','video_reformulated'=>false];
?>
<!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Témoignages — ARI</title><link rel="stylesheet" href="/admin/admin.css?v=20261120-2"><link rel="stylesheet" href="/admin/community.css?v=20261211-1"></head><body>
<header class="topbar"><img src="/assets/logo-ari.webp" alt="ARI"><strong>Témoignages</strong><nav><a href="/admin/">Personnalisation</a><a href="/admin/formations.php">Formations</a><a href="/admin/candidatures.php">Candidatures</a><a href="/admin/logout.php">Déconnexion</a></nav></header>
<main class="shell"><h1>Témoignages</h1><p>Modifiez les portraits, les textes et leur ordre. Les trois premiers témoignages visibles sont présentés sur l’accueil ; la page Témoignages les rassemble tous. Les exemples restent signalés comme fictifs.</p>
<?php if($notice):?><p class="notice" role="status"><?= $e($notice) ?></p><?php endif;?><?php if($error):?><p class="notice error" role="alert"><?= $e($error) ?></p><?php endif;?>
<?php foreach($rows as $row):?><section class="panel testimonial-editor"><h2><?= $row['id']?'Modifier le témoignage n°'.(int)$row['id']:'Ajouter un témoignage' ?></h2>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= $e(ari_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<p class="field"><label>Nom affiché (trois éléments maximum pour les participantes)<input name="label" maxlength="120" required value="<?= $e((string)$row['label']) ?>"></label></p>
<input type="hidden" name="photo_path" value="<?= $e((string)($row['photo_path']??'')) ?>">
<?php if(!empty($row['photo_path'])&&ari_testimonial_photo_path($row['photo_path'])):?><img class="testimonial-admin-portrait" src="<?= $e($row['photo_path']) ?>" alt="Portrait actuel" width="112" height="112"><?php endif;?>
<p class="field"><label>Ajouter ou remplacer le portrait<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><small>JPG, PNG ou WebP · 2 Mo maximum. Une image carrée est recommandée.</small></p>
<label class="community-checkbox"><input type="checkbox" name="remove_photo"> Retirer le portrait actuel</label>
<p class="field"><label>Contexte en français<input name="context_fr" maxlength="180" placeholder="Participante à une formation ARI" value="<?= $e((string)($row['context_fr']??'')) ?>"></label></p>
<p class="field"><label>Résumé pour l’accueil (facultatif)<textarea name="summary_fr" maxlength="400" rows="2"><?= $e((string)($row['summary_fr']??'')) ?></textarea></label><small>Sans résumé, le texte complet est utilisé.</small></p>
<p class="field"><label>Témoignage complet en français<textarea name="quote_fr" maxlength="1200" rows="4" required><?= $e((string)$row['quote_fr']) ?></textarea></label></p>
<details class="testimonial-english"><summary>Version anglaise (facultative)</summary>
<p class="field"><label>Contexte en anglais<input name="context_en" maxlength="180" value="<?= $e((string)($row['context_en']??'')) ?>"></label></p>
<p class="field"><label>Résumé pour l’accueil en anglais<textarea name="summary_en" maxlength="400" rows="2"><?= $e((string)($row['summary_en']??'')) ?></textarea></label></p>
<p class="field"><label>Témoignage complet en anglais<textarea name="quote_en" maxlength="1200" rows="4"><?= $e((string)$row['quote_en']) ?></textarea></label></p></details>
<p class="field"><label>Ordre d’affichage<input type="number" name="sort_order" min="0" max="999" value="<?= (int)$row['sort_order'] ?>"></label></p>
<label class="community-checkbox"><input type="checkbox" name="video_reformulated" <?= !empty($row['video_reformulated'])?'checked':'' ?>> Recueilli en vidéo et reformulé fidèlement pour la lecture</label>
<label class="community-checkbox"><input type="checkbox" name="is_fictional" <?= $row['is_fictional']?'checked':'' ?>> Exemple fictif — ne pas décocher avant son remplacement par un témoignage réel validé.</label>
<label class="community-checkbox"><input type="checkbox" name="visible" <?= $row['visible']?'checked':'' ?>> Visible sur le site (décochez pour masquer)</label>
<button class="button" type="submit">Enregistrer</button></form></section><?php endforeach;?></main></body></html>
