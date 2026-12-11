<?php
declare(strict_types=1);
require __DIR__.'/ari-agent-api.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
$origin=(string)($_SERVER['HTTP_ORIGIN']??'');
if($origin!==''&&!in_array($origin,[ARI_PUBLIC_ORIGIN,'https://www.agileresources-intl.com'],true)){http_response_code(403);echo '{"error":"Origin not allowed"}';exit;}
if($origin!==''){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');}
header('Access-Control-Allow-Methods: POST, OPTIONS');header('Access-Control-Allow-Headers: Content-Type, Accept, MCP-Protocol-Version');
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='OPTIONS'){http_response_code(204);exit;}
if($method!=='POST'){http_response_code(405);header('Allow: POST, OPTIONS');echo '{"error":"Use MCP JSON-RPC POST; SSE is not offered."}';exit;}
function ari_mcp_error(int $code,string $message,mixed $id=null,int $http=200): never {http_response_code($http);echo json_encode(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>$code,'message'=>$message]],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);exit;}
if((int)($_SERVER['CONTENT_LENGTH']??0)>65536)ari_mcp_error(-32600,'Request too large',null,413);
if(strtolower(trim(explode(';',(string)($_SERVER['CONTENT_TYPE']??''))[0]))!=='application/json')ari_mcp_error(-32600,'Content-Type must be application/json',null,415);
$version=(string)($_SERVER['HTTP_MCP_PROTOCOL_VERSION']??'');if($version!==''&&$version!=='2025-11-25')ari_mcp_error(-32600,'Unsupported protocol version',null,400);
try{$raw=file_get_contents('php://input',false,null,0,65537);if(strlen($raw)>65536)ari_mcp_error(-32600,'Request too large',null,413);$request=json_decode($raw,false,64,JSON_THROW_ON_ERROR);}catch(Throwable $e){ari_mcp_error(-32700,'Parse error',null,400);}
if(!is_object($request)||($request->jsonrpc??'')!=='2.0'||!is_string($request->method??null))ari_mcp_error(-32600,'Invalid JSON-RPC request',null,400);
if(!property_exists($request,'id')){http_response_code(202);exit;}
$id=$request->id;if(!is_string($id)&&!is_int($id)&&$id!==null)ari_mcp_error(-32600,'Invalid request id',null,400);
$params=$request->params??new stdClass();if(!is_object($params))ari_mcp_error(-32602,'Parameters must be an object',$id);
try{
 switch($request->method){
  case 'initialize':
   if(!is_string($params->protocolVersion??null)||!is_object($params->clientInfo??null)||!is_object($params->capabilities??null))throw new InvalidArgumentException('Initialization parameters are required.');
   $result=['protocolVersion'=>'2025-11-25','capabilities'=>['tools'=>(object)[],'resources'=>(object)[]],'serverInfo'=>['name'=>'com.agileresources-intl/public-content','title'=>'ARI Public Information','version'=>'1.0.0','websiteUrl'=>ARI_PUBLIC_ORIGIN],'instructions'=>'Read-only public ARI information. Applications, CVs and administration are not available through this server.'];break;
  case 'ping':$result=(object)[];break;
  case 'tools/list':$result=['tools'=>ari_agent_tools()];break;
  case 'tools/call':
   if(!is_string($params->name??null)||!is_object($params->arguments??new stdClass()))throw new InvalidArgumentException('Tool name and object arguments are required.');
   $result=ari_agent_call($params->name,(array)($params->arguments??new stdClass()));break;
  case 'resources/list':
   $list=[['uri'=>'mcp://server-card.json','name'=>'ARI MCP Server Card','mimeType'=>'application/json']];
   foreach(ari_public_data()['pages'] as $p)$list[]=['uri'=>$p['markdown_url'],'name'=>$p['title'],'description'=>$p['description'],'mimeType'=>'text/markdown'];$result=['resources'=>$list];break;
  case 'resources/templates/list':$result=['resourceTemplates'=>[]];break;
  case 'resources/read':
   $uri=$params->uri??null;if(!is_string($uri))throw new InvalidArgumentException('Resource URI is required.');
   if($uri==='mcp://server-card.json'){$result=['contents'=>[['uri'=>$uri,'mimeType'=>'application/json','text'=>file_get_contents(__DIR__.'/.well-known/mcp/server-card.json')]]];break;}
   $found=null;foreach(ari_public_data()['pages'] as $p)if($p['markdown_url']===$uri||$p['canonical']===$uri){$found=$p;break;}
   if(!$found)throw new InvalidArgumentException('Unknown public resource.');
   $result=['contents'=>[['uri'=>$uri,'mimeType'=>'text/markdown','text'=>ari_public_markdown($found)]]];break;
  case 'server/discover':$result=json_decode(file_get_contents(__DIR__.'/.well-known/mcp/server-card.json'),false,512,JSON_THROW_ON_ERROR);break;
  default:ari_mcp_error(-32601,'Method not found',$id);
 }
 echo json_encode(['jsonrpc'=>'2.0','id'=>$id,'result'=>$result],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
}catch(InvalidArgumentException $e){ari_mcp_error(-32602,$e->getMessage(),$id);}catch(Throwable $e){ari_mcp_error(-32603,'Public information is temporarily unavailable.',$id);}
