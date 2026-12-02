<?php
declare(strict_types=1);
// FVP Phase 3: editorial pages. User input is always displayed as escaped text.
function pagesSchema(PDO $pdo):void{
 $pdo->exec("CREATE TABLE IF NOT EXISTS fvp_pages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  title VARCHAR(180) NOT NULL,
  summary VARCHAR(300) NOT NULL DEFAULT '',
  body MEDIUMTEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  author_id BIGINT UNSIGNED NOT NULL,
  updated_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  published_at DATETIME NULL,
  INDEX(status,published_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function pagesAllowed(string $role,string $action):bool{
 if($action==='edit')return in_array($role,['editor','operational_admin'],true);
 if($action==='publish')return $role==='operational_admin';
 return false;
}
function pagesSlug(string $slug):bool{
 return (bool)preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)&&strlen($slug)<=120
  &&!in_array($slug,['backend','index','privacy','pagina','page'],true);
}
function pagesList(PDO $pdo,int $userId,string $role):array{
 if($role==='operational_admin')return $pdo->query('SELECT id,slug,title,status,updated_at FROM fvp_pages ORDER BY updated_at DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare('SELECT id,slug,title,status,updated_at FROM fvp_pages WHERE author_id=? ORDER BY updated_at DESC LIMIT 200');
 $q->execute([$userId]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function pagesFind(PDO $pdo,int $id,int $userId,string $role):?array{
 $q=$pdo->prepare('SELECT * FROM fvp_pages WHERE id=?'.($role==='operational_admin'?'':' AND author_id=? AND status=\'draft\''));
 $q->execute($role==='operational_admin'?[$id]:[$id,$userId]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
}
function pagesDispatch(PDO $pdo,array $actor):void{
 $act=(string)($_POST['action']??'');
 if(!in_array($act,['page_save','page_publish','page_unpublish'],true))return;
 if(!pagesAllowed((string)$actor['role_id'],$act==='page_save'?'edit':'publish')){http_response_code(403);exit('Operazione non autorizzata.');}
 if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Token CSRF non valido.');}
 $id=filter_var($_POST['page_id']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
 $existing=$id?pagesFind($pdo,$id,(int)$actor['id'],(string)$actor['role_id']):null;
 if($id&&!$existing){http_response_code(404);exit('Pagina non trovata.');}
 if($act==='page_save'){
  $title=trim((string)($_POST['title']??''));$slug=trim((string)($_POST['slug']??''));
  $summary=trim((string)($_POST['summary']??''));$body=trim((string)($_POST['body']??''));
  if(mb_strlen($title)<3||mb_strlen($title)>180||!pagesSlug($slug)||mb_strlen($summary)>300||mb_strlen($body)>100000||mb_strlen($body)<10){
   $_SESSION['pages_notice']='Verifica titolo (3–180), slug, riepilogo (massimo 300) e testo (10–100.000 caratteri).';
  }else{
   try{
    if($existing){
     $q=$pdo->prepare('UPDATE fvp_pages SET slug=?,title=?,summary=?,body=?,updated_by=?,updated_at=UTC_TIMESTAMP() WHERE id=?');
     $q->execute([$slug,$title,$summary,$body,$actor['id'],$id]);
    }else{
     $q=$pdo->prepare("INSERT INTO fvp_pages (slug,title,summary,body,status,author_id,updated_by,created_at,updated_at) VALUES (?,?,?,?,'draft',?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())");
     $q->execute([$slug,$title,$summary,$body,$actor['id'],$actor['id']]);$id=(int)$pdo->lastInsertId();
    }
    $_SESSION['pages_notice']='Bozza salvata.';auditEvent($pdo,'page_save','success');
   }catch(PDOException $ex){if($ex->getCode()==='23000')$_SESSION['pages_notice']='Lo slug è già utilizzato.';else throw $ex;}
  }
 }elseif($existing){
  $status=$act==='page_publish'?'published':'draft';
  $q=$pdo->prepare("UPDATE fvp_pages SET status=?,published_at=IF(?='published',UTC_TIMESTAMP(),NULL),updated_by=?,updated_at=UTC_TIMESTAMP() WHERE id=?");
  $q->execute([$status,$status,$actor['id'],$id]);
  auditEvent($pdo,$act,'success');$_SESSION['pages_notice']=$status==='published'?'Pagina pubblicata.':'Pagina ritirata dalla pubblicazione.';
 }
 header('Location: ./?section=pages'.($id?'&edit='.$id:''),true,303);exit;
}
function pagesText(string $s):string{
 $paragraphs=preg_split('/\\R\\s*\\R/u',trim($s))?:[];
 return implode("\n",array_map(static fn($p)=>'<p>'.nl2br(htmlspecialchars(trim($p),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'),false).'</p>',$paragraphs));
}
