<?php
declare(strict_types=1);
require_once __DIR__.'/portal_language.php';

const ESPORTS_PUBLIC_HTML_TTL=21600;

/** Only reviewed public, read-only pages. No member profiles or stateful forms. */
function esportsPublicHtmlPages(): array
{
    return ['index.php','about-programme.php','manuals.php','learning_modules.php','tournaments.php'];
}

function esportsPublicHtmlTarget(string $root,array $server,array $session,string $language): ?array
{
    if(($server['REQUEST_METHOD']??'')!=='GET'||($server['QUERY_STRING']??'')!==''||$language!=='en')return null;
    foreach(['flash','admin_authenticated','school_authenticated','teacher_authenticated','parent_authenticated','jpn_authenticated','portal_role'] as $key){
        if(!empty($session[$key]))return null;
    }
    $script=$server['SCRIPT_FILENAME']??'';
    if(!is_string($script)||$script==='')return null;
    $rootPath=realpath($root);
    $scriptPath=realpath($script);
    if($rootPath===false||$scriptPath===false||dirname($scriptPath)!==$rootPath)return null;
    $page=basename($scriptPath);
    if(!in_array($page,esportsPublicHtmlPages(),true))return null;
    $name=pathinfo($page,PATHINFO_FILENAME).'.html';
    $dir=$rootPath.DIRECTORY_SEPARATOR.'html';
    if(is_link($dir))return null;
    $path=$dir.DIRECTORY_SEPARATOR.$name;
    if(is_link($path))return null;
    return ['page'=>$page,'dir'=>$dir,'path'=>$path,'url'=>'/html/'.$name];
}

function esportsPublicHtmlFresh(array $target,?int $now=null): bool
{
    $path=$target['path'];
    clearstatcache(true,$path);
    if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)===0)return false;
    $mtime=filemtime($path);
    $now=$now??time();
    return $mtime!==false&&$mtime<=$now&&$now-$mtime<ESPORTS_PUBLIC_HTML_TTL;
}

function esportsPublicHtmlRedirect(array $target,string $status): void
{
    header('Cache-Control: private, no-store');
    header('X-Static-HTML: '.$status);
    header('Location: '.$target['url'],true,302);
}

/** Called after session setup and version invalidation, before MySQL bootstrap. */
function esportsPublicHtmlEarlyRedirect(string $root): void
{
    if(PHP_SAPI==='cli'||headers_sent()||!empty($GLOBALS['disableStaticHtmlGeneration']))return;
    $target=esportsPublicHtmlTarget($root,$_SERVER,$_SESSION??[],portalLanguage());
    if($target!==null&&esportsPublicHtmlFresh($target)){
        esportsPublicHtmlRedirect($target,'REDIRECT-HIT');
        exit;
    }
}

/** Publish only complete successful documents, never error/partial/token-bearing output. */
function esportsPublicHtmlWrite(array $target,string $buffer): bool
{
    if(!preg_match('/<head(?:\\s[^>]*)?>/i',$buffer)||!preg_match('~</html>\\s*$~i',$buffer)
        ||preg_match('/name=["\\x27]csrf_token["\\x27]/i',$buffer))return false;
    $dir=$target['dir'];$path=$target['path'];
    if(is_link($dir)||is_link($path))return false;
    if(!is_dir($dir)&&!@mkdir($dir,0755,true)&&!is_dir($dir))return false;
    if(!is_writable($dir))return false;
    if(stripos($buffer,'<base ')===false){
        $buffer=preg_replace('/<head([^>]*)>/i','<head$1>'."\n    <base href=\"/\">",$buffer,1)??$buffer;
    }
    $tmp=tempnam($dir,'.html-');
    if($tmp===false)return false;
    try{
        $bytes=@file_put_contents($tmp,$buffer,LOCK_EX);
        if($bytes!==strlen($buffer))return false;
        @chmod($tmp,0644);
        // Never unlink the previous good snapshot before its replacement is ready.
        return @rename($tmp,$path);
    }finally{if(is_file($tmp))@unlink($tmp);}
}

function esportsPublicHtmlStartGeneration(string $root,string $page,string $role): void
{
    if(PHP_SAPI==='cli'||$role!=='guest'||headers_sent()||!empty($GLOBALS['disableStaticHtmlGeneration']))return;
    $target=esportsPublicHtmlTarget($root,$_SERVER,$_SESSION??[],portalLanguage());
    if($target===null||$target['page']!==$page)return;
    // Another request may have created the file since the early check.
    if(esportsPublicHtmlFresh($target)){
        esportsPublicHtmlRedirect($target,'REDIRECT-HIT');
        exit;
    }
    header('X-Static-HTML: '.(is_file($target['path'])?'STALE-REGENERATE':'MISS-GENERATE'));
    ob_start(static function(string $buffer,int $phase)use($target):string{
        if(!($phase&PHP_OUTPUT_HANDLER_FINAL)||($phase&PHP_OUTPUT_HANDLER_CLEAN))return $buffer;
        $status=http_response_code();
        $last=error_get_last();
        if(($status!==false&&$status!==200)||($last&&in_array($last['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR],true)))return $buffer;
        if(!empty($_SESSION['flash'])||esportsPublicHtmlTarget(dirname($target['dir']),$_SERVER,$_SESSION??[],portalLanguage())!==$target)return $buffer;
        if(esportsPublicHtmlWrite($target,$buffer)&&!headers_sent()){
            esportsPublicHtmlRedirect($target,'REDIRECT-GENERATED');
            return '';
        }
        return $buffer;
    });
}
