<?php
declare(strict_types=1);
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){http_response_code(404);exit;}
require_once __DIR__.'/ari-public.php';
function ari_agent_tools(): array {
    static $tools;if($tools!==null)return $tools;
    $tools=json_decode(file_get_contents(__DIR__.'/public-content/tools.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($tools as &$tool)if($tool['inputSchema']['properties']===[])$tool['inputSchema']['properties']=(object)[];unset($tool);
    return $tools;
}
function ari_agent_validate(string $name,array $args): void {
    $schema=null;foreach(ari_agent_tools() as $tool)if($tool['name']===$name){$schema=$tool['inputSchema'];break;}
    if(!$schema)throw new InvalidArgumentException('Unknown public tool.');
    $properties=(array)$schema['properties'];
    foreach($schema['required']??[] as $key)if(!array_key_exists($key,$args))throw new InvalidArgumentException('Missing argument: '.$key);
    foreach($args as $key=>$value){
        if(!array_key_exists($key,$properties))throw new InvalidArgumentException('Unexpected argument.');
        $spec=$properties[$key];
        if($spec['type']==='string'){
            if(!is_string($value)||!preg_match('/^.{'.($spec['minLength']??0).','.($spec['maxLength']??200).'}$/usD',$value)||preg_match('/[\x00-\x1f\x7f]/',$value))throw new InvalidArgumentException('Invalid argument: '.$key);
            if(isset($spec['enum'])&&!in_array($value,$spec['enum'],true))throw new InvalidArgumentException('Invalid language.');
        }elseif($spec['type']==='integer'&&(!is_int($value)||$value<$spec['minimum']||$value>$spec['maximum']))throw new InvalidArgumentException('Invalid limit.');
    }
}
function ari_agent_normalise(string $s): string {return strtolower(strtr($s,['É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','À'=>'a','Â'=>'a','Ä'=>'a','à'=>'a','â'=>'a','ä'=>'a','Î'=>'i','Ï'=>'i','î'=>'i','ï'=>'i','Ô'=>'o','Ö'=>'o','ô'=>'o','ö'=>'o','Ù'=>'u','Û'=>'u','Ü'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ç'=>'c','ç'=>'c','Œ'=>'oe','œ'=>'oe']));}
function ari_agent_call(string $name,array $args): array {
    ari_agent_validate($name,$args);$lang=$args['language']??'fr';$data=ari_public_data();
    switch($name){
      case 'ari_read_page':
        $page=ari_public_page($args['path']);if(!$page)throw new InvalidArgumentException('Only published public page paths are accepted.');
        $out=['url'=>$page['canonical'],'title'=>$page['title'],'language'=>$page['language'],'markdown'=>ari_public_markdown($page)];break;
      case 'ari_contact_details':
        $o=ari_public_organization();$out=['name'=>$o['name'],'email'=>$o['email'],'mailto'=>'mailto:'.$o['email'],'website'=>$o['url'],'contactUrl'=>$o['url'].'/contact','candidateSubmissionUrl'=>$o['url'].'/candidats#candidature','areaServed'=>$o['areaServed']];if($o['sameAs'])$out['profiles']=$o['sameAs'];break;
      case 'ari_list_training':
        $out=[];foreach($data['courses'] as $c)$out[]=['reference'=>$c['ref'],'name'=>$c[$lang]['title'],'description'=>$c[$lang]['description'],'objective'=>$c[$lang]['objective'],'audience'=>$c[$lang]['public'],'modules'=>$c[$lang]['modules'],'url'=>ARI_PUBLIC_ORIGIN.($lang==='en'?'/en':'').'/catalogue/'.$c['id']];$out=['language'=>$lang,'programmes'=>$out];break;
      case 'ari_search_pages':
        $query=trim(ari_agent_normalise($args['query']));$terms=preg_split('/\s+/u',$query,-1,PREG_SPLIT_NO_EMPTY);if(!$terms)throw new InvalidArgumentException('A search query is required.');$hits=[];
        foreach($data['pages'] as $page){if($page['language']!==$lang)continue;$text=ari_public_markdown($page);$hay=ari_agent_normalise($page['h1'].' '.$page['description'].' '.$text);$score=0;foreach($terms as $term){if(!str_contains($hay,$term)){$score=0;break;}$score+=substr_count($hay,$term);if(str_contains(ari_agent_normalise($page['h1']),$term))$score+=20;}
          if($score)$hits[]=['score'=>$score,'url'=>$page['canonical'],'title'=>$page['title'],'description'=>$page['description'],'markdownUrl'=>$page['markdown_url']];
        }
        usort($hits,static fn($a,$b)=>($b['score']<=>$a['score'])?:strcmp($a['url'],$b['url']));$out=['query'=>$args['query'],'language'=>$lang,'results'=>array_map(static function($x){unset($x['score']);return $x;},array_slice($hits,0,$args['limit']??5))];break;
      default:throw new InvalidArgumentException('Unknown public tool.');
    }
    return ['content'=>[['type'=>'text','text'=>isset($out['markdown'])?$out['markdown']:json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]],'structuredContent'=>$out,'isError'=>false];
}
