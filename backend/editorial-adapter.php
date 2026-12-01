<?php
declare(strict_types=1);
require_once __DIR__.'/editorial/posts.php';
function editorialAccess(string $role):bool{return roleAllows($role,'posts.draft')||roleAllows($role,'posts.own.draft')||roleAllows($role,'posts.review')||roleAllows($role,'posts.manage');}
function editorialPermissions(array $a):array{
 $r=$a['role_id'];return [roleAllows($r,'posts.draft')||roleAllows($r,'posts.own.draft'),roleAllows($r,'posts.review')||roleAllows($r,'posts.manage'),roleAllows($r,'posts.publish')];
}
function editorialStore(PDO $pdo):\TWC\Editorial\Posts{return new \TWC\Editorial\Posts($pdo,'fvp_');}
function editorialDispatch(PDO $pdo,array $a,string $act):void{
 if(!editorialAccess($a['role_id'])){http_response_code(403);exit('Operazione non autorizzata.');}
 [$draft,$review,$approve]=editorialPermissions($a);$store=editorialStore($pdo);$actor=(int)$a['id'];
 try{
  if($act==='post_install'){
   if(!$approve)throw new DomainException('permission');$store->install();
  }elseif($act==='post_create'){
   $slug=$_POST['slug']??null;if(!is_string($slug))throw new InvalidArgumentException('slug');$store->create($actor,$draft,$slug,$_POST);
  }else{
   $id=filter_var($_POST['post_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   $rev=filter_var($_POST['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if(!$id||!$rev)throw new InvalidArgumentException('id');
   if($act==='post_export'){
    $data=$store->export($id,$actor,$approve);if($data['revision']!==$rev)throw new DomainException('stale revision');
    $q=$pdo->prepare('SELECT first_name,last_name FROM fvp_staff_profiles WHERE account_id=?');$q->execute([$data['author_id']]);$profile=$q->fetch(PDO::FETCH_ASSOC);
    $name=trim(($profile['first_name']??'').' '.($profile['last_name']??''));if($name==='')throw new DomainException('missing author profile');
    unset($data['author_id']);$data['author']=$name;
    $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
    header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="post-'.$id.'-r'.$rev.'.json"');header('Cache-Control: no-store');echo $json;exit;
   }
   $store->change($id,$rev,$actor,substr($act,5),$draft,$review,$approve,$_POST);
  }
  $_SESSION['post_notice']='Operazione completata.';
 }catch(Throwable $ex){$_SESSION['post_notice']='Operazione non riuscita: verifica autorizzazioni, dati, installazione e revisione corrente.';}
 header('Location: ./?section=posts',true,303);exit;
}
