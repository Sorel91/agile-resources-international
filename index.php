<?php
declare(strict_types=1);
require __DIR__.'/ari-public.php';
header('X-Content-Type-Options: nosniff');
header('X-ARI-Public-Version: 20261211-agent-3');
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
$raw=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if(in_array($raw,['/index.php','/index.html'],true)){header('Location: /',true,308);exit;}
if(in_array($raw,['/mcp/server-card','/.well-known/mcp/server-card','/.well-known/mcp-server-card.json'],true)){
    header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: public, max-age=300');
    if($method!=='HEAD')readfile(__DIR__.'/.well-known/mcp/server-card.json');exit;
}
$path=$raw==='/'?'/':rtrim($raw,'/');$explicitMarkdown=str_ends_with($path,'.md');
if($explicitMarkdown){$path=substr($path,0,-3);if($path==='/index')$path='/';if($path==='/en/index')$path='/en';}
try{$page=ari_public_page($path);}catch(Throwable $e){http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');if($method!=='HEAD')echo 'Public content is temporarily unavailable.';exit;}
if($page && !$explicitMarkdown && $path!==$raw){header('Location: '.$path,true,308);exit;}
function ari_accept_quality(string $accept,string $mime): float {
    $best=-1;$quality=0.0;[$major]=explode('/',$mime,2);
    foreach(explode(',',$accept) as $part){$bits=array_map('trim',explode(';',strtolower($part)));$range=array_shift($bits);$specific=$range===$mime?2:($range===$major.'/*'?1:($range==='*/*'?0:-1));if($specific<0)continue;$q=1.0;foreach($bits as $bit)if(str_starts_with($bit,'q='))$q=is_numeric(substr($bit,2))?max(0.0,min(1.0,(float)substr($bit,2))):0.0;if($specific>$best){$best=$specific;$quality=$q;}}
    return $quality;
}
$accept=(string)($_SERVER['HTTP_ACCEPT']??'text/html');
$markdown=$explicitMarkdown||(stripos($accept,'text/markdown')!==false&&ari_accept_quality($accept,'text/markdown')>0&&ari_accept_quality($accept,'text/markdown')>=ari_accept_quality($accept,'text/html'));
header('Vary: Accept');
if(!$page){
    http_response_code(404);header('X-Robots-Tag: noindex');header('Cache-Control: no-store');header('Content-Type: '.($markdown?'text/markdown':'text/html').'; charset=UTF-8');
    if($method!=='HEAD')echo $markdown?"# Page introuvable / Page not found\n\n[Accueil / Home](https://agileresources-intl.com/)\n":'<!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Page introuvable — ARI</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="section"><h1>Page introuvable</h1><p>Cette page n’existe pas. This page could not be found.</p><a href="/">Retour à l’accueil / Back to home</a></main></body></html>';
    exit;
}
header('Content-Language: '.$page['language']);
header('Link: <'.$page['canonical'].'>; rel="canonical", <'.$page['markdown_url'].'>; rel="alternate"; type="text/markdown", <'.ARI_PUBLIC_ORIGIN.'/llms.txt>; rel="describedby"; type="text/plain", <'.ARI_PUBLIC_ORIGIN.'/sitemap.xml>; rel="sitemap"; type="application/xml", <'.ARI_PUBLIC_ORIGIN.'/.well-known/mcp/server-card.json>; rel="https://modelcontextprotocol.io/server-card"; type="application/json"');
header('Cache-Control: public, no-cache');
if($markdown){$body=ari_public_markdown($page);header('Content-Type: text/markdown; charset=UTF-8');header('Content-Location: '.$page['markdown_url']);}
else{
    header('Content-Type: text/html; charset=UTF-8');
    $template=file_get_contents(__DIR__.'/index.html');$e='ari_public_escape';
    $template=str_replace('<html lang="fr">','<html lang="'.$page['language'].'" data-ari-rendered="true">',$template);
    $template=preg_replace('~<title>.*?</title>~s','<title>'.$e($page['title']).'</title>',$template,1);
    $template=preg_replace('~<meta name="description" content="[^"]*">~','<meta name="description" content="'.$e($page['description']).'">',$template,1);
    foreach(['title'=>$page['title'],'description'=>$page['description']] as $name=>$value)$template=preg_replace('~<meta property="og:'.$name.'" content="[^"]*">~','<meta property="og:'.$name.'" content="'.$e($value).'">',$template,1);
    if(!empty($page['image'])){
        $template=preg_replace('~<meta property="og:image" content="[^"]*">~','<meta property="og:image" content="'.$e($page['image']).'">',$template,1);
        $template=preg_replace('~<meta property="og:image:alt" content="[^"]*">~','<meta property="og:image:alt" content="'.$e($page['h1']).'">',$template,1);
    }
    $base=ARI_PUBLIC_ORIGIN;$fr=$base.$page['route'];$en=$base.($page['route']==='/'?'/en':'/en'.$page['route']);
    $head='<link rel="canonical" href="'.$e($page['canonical']).'">' ."\n".'<meta property="og:url" content="'.$e($page['canonical']).'">' ."\n".'<link rel="alternate" hreflang="fr" href="'.$e($fr).'">' ."\n".'<link rel="alternate" hreflang="en" href="'.$e($en).'">' ."\n".'<link rel="alternate" hreflang="x-default" href="'.$e($fr).'">' ."\n".'<link rel="alternate" type="text/markdown" href="'.$e($page['markdown_url']).'" title="Markdown">' ."\n".'<script type="application/ld+json">'.json_encode(ari_public_schema($page),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>' ."\n";
    $template=str_replace('</head>',$head.'</head>',$template);
    $html=ari_public_images($page['html']);
    if(str_contains($html,'<!--ARI_TESTIMONIAL_SECTION-->'))$html=str_replace('<!--ARI_TESTIMONIAL_SECTION-->',ari_public_testimonial_section($page),$html);
    $body=str_replace('<div id="app"></div>','<div id="app">'.$html.'</div>',$template);
}
$etag='"'.hash('sha256',$body).'"';header('ETag: '.$etag);
$matches=array_map(static fn($tag)=>preg_replace('/^W\//','',trim($tag)),explode(',',(string)($_SERVER['HTTP_IF_NONE_MATCH']??'')));
if(in_array($etag,$matches,true)||in_array('*',$matches,true)){http_response_code(304);exit;}
if($method!=='HEAD')echo $body;
