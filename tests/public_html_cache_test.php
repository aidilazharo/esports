<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/public_html_cache.php';
function checkHtmlCache(bool $ok,string $message):void{
    if(!$ok){fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
$root=sys_get_temp_dir().'/esports-html-test-'.bin2hex(random_bytes(6));
mkdir($root,0700);
try{
    foreach(array_merge(esportsPublicHtmlPages(),['login.php','register_student.php','student_profile.php','school_profile.php','events-competitions.php','student_payment.php','school_report.php']) as $page)file_put_contents($root.'/'.$page,'<?php');
    $server=['REQUEST_METHOD'=>'GET','QUERY_STRING'=>'','SCRIPT_FILENAME'=>$root.'/index.php'];
    $target=esportsPublicHtmlTarget($root,$server,[],'en');
    checkHtmlCache($target!==null&&$target['url']==='/html/index.html','Homepage routing');
    checkHtmlCache(!esportsPublicHtmlFresh($target),'Missing snapshot');
    checkHtmlCache(!esportsPublicHtmlWrite($target,'<head></head>partial'),'Partial response rejected');
    checkHtmlCache(!esportsPublicHtmlWrite($target,'<html><head></head><body><input name="csrf_token"></body></html>'),'CSRF output rejected');
    checkHtmlCache(esportsPublicHtmlWrite($target,'<!doctype html><html><head></head><body>Public</body></html>'),'Atomic generation');
    checkHtmlCache(esportsPublicHtmlFresh($target),'Fresh snapshot');
    checkHtmlCache(str_contains(file_get_contents($target['path']),'<base href="/">'),'Root base URL');
    touch($target['path'],time()-21601);
    checkHtmlCache(!esportsPublicHtmlFresh($target),'Six-hour expiration');
    checkHtmlCache(!esportsPublicHtmlWrite($target,'error'),'Invalid replacement rejected');
    checkHtmlCache(str_contains(file_get_contents($target['path']),'Public'),'Previous good file retained');
    foreach(['login.php','register_student.php','student_profile.php','school_profile.php','events-competitions.php','student_payment.php','school_report.php'] as $page){
        checkHtmlCache(esportsPublicHtmlTarget($root,array_replace($server,['SCRIPT_FILENAME'=>$root.'/'.$page]),[],'en')===null,'Blocked '.$page);
    }
    foreach(['admin_authenticated','school_authenticated','teacher_authenticated','parent_authenticated','jpn_authenticated','portal_role','flash'] as $key){
        checkHtmlCache(esportsPublicHtmlTarget($root,$server,[$key=>true],'en')===null,'Session bypass '.$key);
    }
    foreach(['ms','zh','ta'] as $lang)checkHtmlCache(esportsPublicHtmlTarget($root,$server,[],$lang)===null,'Language bypass '.$lang);
    checkHtmlCache(esportsPublicHtmlTarget($root,array_replace($server,['REQUEST_METHOD'=>'POST']),[],'en')===null,'POST bypass');
    checkHtmlCache(esportsPublicHtmlTarget($root,array_replace($server,['QUERY_STRING'=>'search=test']),[],'en')===null,'Query bypass');
    $config=file_get_contents(dirname(__DIR__).'/config.php');
    checkHtmlCache(strpos($config,'esportsPublicHtmlEarlyRedirect(__DIR__)')<strpos($config,'new PDO('),'Redirect before MySQL');
    $tournaments=file_get_contents(dirname(__DIR__).'/tournaments.php');
    checkHtmlCache(str_contains($tournaments,'action="/tournaments.php"'),'Static tournament filter posts to PHP');
    checkHtmlCache(str_contains($tournaments,"return '/tournaments.php' ."),'Static tournament pagination points to PHP');
    echo "Public HTML cache checks passed.".PHP_EOL;
}finally{
    foreach(glob($root.'/html/*')?:[] as $file)unlink($file);
    if(is_dir($root.'/html'))rmdir($root.'/html');
    foreach(glob($root.'/*')?:[] as $file)unlink($file);
    rmdir($root);
}
