<?php
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
const ARI_PUBLIC_ORIGIN = 'https://agileresources-intl.com';
function ari_public_data(): array {
    static $data;
    if ($data === null) {
        $raw = file_get_contents(__DIR__.'/public-content/pages.json.gz');
        $decoded = $raw === false ? false : gzdecode($raw);
        $data = $decoded === false ? null : json_decode($decoded,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($data) || !isset($data['pages'])) throw new RuntimeException('Public content unavailable.');
    }
    return $data;
}
function ari_public_organization(): array {
    static $org;
    return $org ??= json_decode(file_get_contents(__DIR__.'/public-content/organization.json'),true,512,JSON_THROW_ON_ERROR);
}
function ari_public_escape(string $text): string { return htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function ari_public_page(string $path): ?array { return ari_public_data()['pages'][$path] ?? null; }
function ari_public_testimonials(): array {
    static $rows;
    if ($rows !== null) return $rows;
    try {
        if (!defined('ARI_PRIVATE_DIR')) define('ARI_PRIVATE_DIR',dirname(__DIR__).'/ari-private');
        require_once __DIR__.'/admin/site-store.php';
        $found = ari_site_db(5)->request(['action'=>'testimonials_public']);
        $rows = array_values(array_filter($found,static fn($r)=>is_array($r)&&isset($r['label'],$r['quote_fr'],$r['id'])));
    } catch (Throwable $e) { $rows = []; }
    return $rows;
}
function ari_public_quote(array $row,bool $en,bool $summary=false): string {
    $full = $en && !empty($row['quote_en']) ? $row['quote_en'] : $row['quote_fr'];
    $text = $summary ? ($en ? ($row['summary_en'] ?? ($row['quote_en'] ? '' : ($row['summary_fr'] ?? ''))) : ($row['summary_fr'] ?? '')) : '';
    $text = trim($text ?: $full);
    $text = preg_replace('/^[«“"]\s*|\s*[»”"]$/u','',$text) ?? $text;
    return $en ? '“'.$text.'”' : '« '.$text.' »';
}
function ari_public_testimonial_section(array $page): string {
    $en=$page['language']==='en';$directory=$page['route']==='/temoignages';$rows=ari_public_testimonials();
    $e='ari_public_escape';$local=$en?'/en':'';
    if (!$directory && !$rows) return '';
    $html='<section class="section testimonials-section'.($directory?' testimonials-directory':'').'"'.($directory?' aria-labelledby="testimonials-title"':' id="temoignages"').' aria-busy="false">';
    if($directory) $html.='<div class="testimonials-directory-heading"><div><p class="eyebrow">'.($en?'Training feedback':'Retours de formation').'</p><h2 id="testimonials-title">'.($en?'What participants took away':'Ce que les participantes en retiennent').'</h2></div><p>'.($en?'Understanding professional expectations, presenting skills and preparing the next steps in a career.':'Mieux comprendre les attentes professionnelles, valoriser ses compétences et préparer la suite de son parcours.').'</p></div><p class="testimonials-status" role="status"'.($rows?' hidden':'').'>'.($en?'Testimonials are temporarily unavailable. Please try again.':'Les témoignages sont temporairement indisponibles. Veuillez réessayer.').'</p>';
    else $html.='<p class="eyebrow">'.($en?'Testimonials':'Témoignages').'</p><h2>'.($en?'They share their experience':'Ils partagent leur expérience').'</h2><p class="testimonial-intro">'.($en?'Participants share what they took away from their ARI training.':'Des participantes reviennent sur ce que leur formation avec ARI leur a apporté.').'</p>';
    $html.='<div class="testimonials-grid">';
    foreach($directory?$rows:array_slice($rows,0,3) as $r){
        $id=(int)$r['id'];$name=preg_replace('/ — témoignage vidéo reformulé$/u','',(string)$r['label']);$context=$en&&!empty($r['context_en'])?$r['context_en']:($r['context_fr']??'');
        $html.='<figure class="testimonial-card" id="temoignage-'.$id.'"><figcaption class="testimonial-identity">';
        $photo=(string)($r['photo_path']??'');
        if(preg_match('~^/(?:assets/testimonials/[a-z0-9-]+\.webp|uploads/testimonials/[a-f0-9]{32}\.(?:jpg|png|webp))$~D',$photo))$html.='<img class="testimonial-portrait" src="'.$e($photo).'" alt="" width="112" height="112" loading="lazy" decoding="async">';
        $tag=$directory?'h3':'p';$html.='<div class="testimonial-person"><'.$tag.' class="testimonial-name">'.$e($name).'</'.$tag.'>'.($context?'<p class="testimonial-context">'.$e($context).'</p>':'').'</div></figcaption>';
        if(!empty($r['is_fictional']))$html.='<p class="testimonial-fictional">'.($en?'Fictional example — for illustration only':'Exemple fictif — illustration uniquement').'</p>';
        $html.='<blockquote>'.$e(ari_public_quote($r,$en,!$directory)).'</blockquote>';
        if(!$directory)$html.='<a class="testimonial-read" href="'.$local.'/temoignages#temoignage-'.$id.'">'.($en?'Read this testimonial →':'Lire ce témoignage →').'</a>';
        $html.='</figure>';
    }
    $html.='</div>';
    if($directory)$html.='<button class="candidate-retry testimonial-retry" type="button"'.($rows?' hidden':'').'>'.($en?'Try again':'Réessayer').'</button>';
    else $html.='<a class="button testimonials-more" href="'.$local.'/temoignages">'.($en?'Discover all testimonials':'Découvrir tous les témoignages').' <span aria-hidden="true">→</span></a>';
    return $html.'</section>';
}
function ari_public_markdown(array $page): string {
    $text=$page['markdown'];
    if(str_contains($text,'<!--ARI_TESTIMONIAL_MARKDOWN-->')){
        $en=$page['language']==='en';$directory=$page['route']==='/temoignages';$rows=ari_public_testimonials();$parts=['## '.($en?'Testimonials':'Témoignages')];
        foreach($directory?$rows:array_slice($rows,0,3) as $r){$parts[]='### '.str_replace(["\n","\r"],' ',(string)$r['label']);if(!empty($r['is_fictional']))$parts[]=$en?'Fictional example — for illustration only':'Exemple fictif — illustration uniquement';$parts[]='> '.str_replace("\n","\n> ",ari_public_quote($r,$en,!$directory));}
        if(!$rows)$parts[]=$en?'Testimonials are temporarily unavailable.':'Les témoignages sont temporairement indisponibles.';
        $text=str_replace('<!--ARI_TESTIMONIAL_MARKDOWN-->',implode("\n\n",$parts),$text);
    }
    $org=ari_public_organization();$en=$page['language']==='en';$prefix=$en?'/en':'';
    return $text."\n\n## ".($en?'Contact and information':'Contact et informations')."\n\n".'- [Contact](mailto:'.$org['email'].")\n".'- ['.($en?'About ARI':'À propos d’ARI').']('.ARI_PUBLIC_ORIGIN.$prefix.'/a-propos)' ."\n".'- ['.($en?'Legal information':'Mentions légales').']('.ARI_PUBLIC_ORIGIN.$prefix.'/mentions-legales)' ."\n".'- ['.($en?'Terms of use':'Conditions d’utilisation').']('.ARI_PUBLIC_ORIGIN.$prefix.'/conditions-utilisation)' ."\n".'- ['.($en?'Privacy':'Confidentialité').']('.ARI_PUBLIC_ORIGIN.$prefix.'/confidentialite)' ."\n";
}
function ari_public_images(string $html): string {
    $path=dirname(__DIR__).'/ari-private/settings.json';$settings=is_readable($path)?json_decode(file_get_contents($path),true):[];$images=$settings['images']??[];
    return preg_replace_callback('/<img\b[^>]*data-ari-image-slot="([a-z0-9_]+)"[^>]*>/i',static function($m)use($images){$url=(string)($images[$m[1]]??'');if(!preg_match('~^/(?:assets|uploads/site)/[A-Za-z0-9._/-]+$~D',$url)&&!preg_match('~^/admin/image\.php\?file=[A-Za-z0-9._-]+$~D',$url))return $m[0];return preg_replace('/\bsrc="[^"]*"/','src="'.ari_public_escape($url).'"',$m[0],1);},$html)??$html;
}
function ari_public_schema(array $page): array {
    $o=ari_public_organization();$base=ARI_PUBLIC_ORIGIN;$en=$page['language']==='en';
    $organization=['@type'=>'Organization','@id'=>$base.'/#organization','name'=>$o['name'],'alternateName'=>$o['alternateName'],'url'=>$base,'logo'=>['@type'=>'ImageObject','url'=>$o['logo']],'description'=>$en?$o['descriptionEn']:$o['description'],'email'=>$o['email'],'areaServed'=>$o['areaServed'],'contactPoint'=>[['@type'=>'ContactPoint','contactType'=>'customer enquiries','email'=>$o['email'],'availableLanguage'=>['French','English'],'url'=>$base.($en?'/en':'').'/contact']]];
    if(!empty($o['sameAs']))$organization['sameAs']=$o['sameAs'];
    $graph=[$organization,['@type'=>'WebSite','@id'=>$base.'/#website','url'=>$base,'name'=>$o['name'],'inLanguage'=>['fr','en'],'publisher'=>['@id'=>$base.'/#organization']],['@type'=>$page['type'],'@id'=>$page['canonical'].'#webpage','url'=>$page['canonical'],'name'=>$page['title'],'description'=>$page['description'],'inLanguage'=>$page['language'],'isPartOf'=>['@id'=>$base.'/#website'],'about'=>['@id'=>$base.'/#organization']]];
    if($page['route']!=='/')$graph[]=['@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>$en?'Home':'Accueil','item'=>$base.($en?'/en':'/')],['@type'=>'ListItem','position'=>2,'name'=>$page['h1'],'item'=>$page['canonical']]]];
    if(isset($page['courseId']))foreach(ari_public_data()['courses'] as $c)if($c['id']===$page['courseId'])$graph[]=['@type'=>'Course','@id'=>$page['canonical'].'#course','name'=>$c[$page['language']]['title'],'description'=>$c[$page['language']]['description'],'url'=>$page['canonical'],'inLanguage'=>$page['language'],'provider'=>['@id'=>$base.'/#organization'],'educationalLevel'=>$c[$page['language']]['public'],'teaches'=>$c[$page['language']]['objective']];
    if(in_array($page['route'],['/services','/entreprises','/candidats'],true))$graph[]=['@type'=>'Service','name'=>$page['h1'],'description'=>$page['description'],'provider'=>['@id'=>$base.'/#organization'],'url'=>$page['canonical'],'areaServed'=>$o['areaServed']];
    return ['@context'=>'https://schema.org','@graph'=>$graph];
}
