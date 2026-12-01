<?php
declare(strict_types=1);
namespace TWC\Editorial;
use PDO;
use DomainException;
use InvalidArgumentException;
use Throwable;

/** Portable editorial domain. Host supplies an authenticated actor and explicit permission. */
final class Posts {
 private string $posts;
 private string $revisions;
 private string $events;
 public function __construct(private PDO $db,string $prefix) {
  if(!preg_match('/^[a-z][a-z0-9_]{0,30}$/D',$prefix))throw new InvalidArgumentException('prefix');
  $this->posts=$prefix.'editorial_posts';$this->revisions=$prefix.'editorial_revisions';$this->events=$prefix.'editorial_events';
 }
 /** Explicit installation only, never on a public request. */
 public function install():void {
  $this->db->exec("CREATE TABLE IF NOT EXISTS {$this->posts} (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,author_id BIGINT UNSIGNED NOT NULL,slug VARCHAR(160) NOT NULL UNIQUE,revision INT UNSIGNED NOT NULL,state VARCHAR(24) NOT NULL,updated_at DATETIME NOT NULL,INDEX(author_id,state)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $this->db->exec("CREATE TABLE IF NOT EXISTS {$this->revisions} (post_id BIGINT UNSIGNED NOT NULL,revision INT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,payload JSON NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(post_id,revision),FOREIGN KEY(post_id) REFERENCES {$this->posts}(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $this->db->exec("CREATE TABLE IF NOT EXISTS {$this->events} (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,post_id BIGINT UNSIGNED NOT NULL,revision INT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,operation VARCHAR(32) NOT NULL,created_at DATETIME NOT NULL,INDEX(post_id,revision),FOREIGN KEY(post_id,revision) REFERENCES {$this->revisions}(post_id,revision)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 }
 public static function content(array $input):array {
  $out=[];
  foreach(['title'=>180,'excerpt'=>500,'body'=>80000,'seo_title'=>70,'seo_description'=>160,'sources'=>10000] as $key=>$max){
   $v=$input[$key]??'';
   if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$max||str_contains($v,"\0"))throw new InvalidArgumentException($key);
   $out[$key]=trim($v);
  }
  if($out['title']===''||$out['body']==='')throw new InvalidArgumentException('title/body');
  return $out;
 }
 public static function transition(string $state,string $action,bool $owner,bool $draft,bool $review,bool $approve):string {
  return match(true){
   $action==='edit'&&$owner&&$draft&&in_array($state,['draft','changes_requested','review','reviewed','approved'],true)=>'draft',
   $action==='submit'&&$owner&&$draft&&in_array($state,['draft','changes_requested'],true)=>'review',
   $action==='review'&&$review&&$state==='review'=>'reviewed',
   $action==='return'&&$review&&in_array($state,['review','reviewed'],true)=>'changes_requested',
   $action==='approve'&&$approve&&$state==='reviewed'=>'approved',
   default=>throw new DomainException('transition denied')
  };
 }
 private function transaction(callable $fn):mixed{
  $this->db->beginTransaction();try{$r=$fn();$this->db->commit();return $r;}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 private function event(int $id,int $revision,int $actor,string $operation):void{
  $q=$this->db->prepare("INSERT INTO {$this->events}(post_id,revision,actor_id,operation,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP())");$q->execute([$id,$revision,$actor,$operation]);
 }
 private function revision(int $id,int $rev,int $actor,array $data):void{
  $q=$this->db->prepare("INSERT INTO {$this->revisions}(post_id,revision,actor_id,payload,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP())");$q->execute([$id,$rev,$actor,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
 }
 public function create(int $actor,bool $draft,string $slug,array $input):int{
  if($actor<1||!$draft)throw new DomainException('permission');
  if(strlen($slug)>160||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))throw new InvalidArgumentException('slug');
  $data=self::content($input);
  return $this->transaction(function()use($actor,$slug,$data){
   $q=$this->db->prepare("INSERT INTO {$this->posts}(author_id,slug,revision,state,updated_at) VALUES (?,?,1,'draft',UTC_TIMESTAMP())");$q->execute([$actor,$slug]);$id=(int)$this->db->lastInsertId();
   $this->revision($id,1,$actor,$data);$this->event($id,1,$actor,'create');return $id;
  });
 }
 public function change(int $id,int $expected,int $actor,string $action,bool $draft,bool $review,bool $approve,array $input=[]):void{
  if($actor<1)throw new DomainException('actor');
  $this->transaction(function()use($id,$expected,$actor,$action,$draft,$review,$approve,$input){
   $q=$this->db->prepare("SELECT * FROM {$this->posts} WHERE id=? FOR UPDATE");$q->execute([$id]);$p=$q->fetch(PDO::FETCH_ASSOC);
   if(!$p||(int)$p['revision']!==$expected)throw new DomainException('stale revision');
   if(in_array($action,['review','approve'],true)&&(int)$p['author_id']===$actor)throw new DomainException('self approval');
   $state=self::transition($p['state'],$action,(int)$p['author_id']===$actor,$draft,$review,$approve);
   $rev=$expected;
   if($action==='edit'){$rev++;$this->revision($id,$rev,$actor,self::content($input));}
   $q=$this->db->prepare("UPDATE {$this->posts} SET state=?,revision=?,updated_at=UTC_TIMESTAMP() WHERE id=?");$q->execute([$state,$rev,$id]);$this->event($id,$rev,$actor,$action);
  });
 }
 public function listing(int $actor,bool $all):array{
  $q=$this->db->prepare("SELECT p.*,r.payload FROM {$this->posts} p JOIN {$this->revisions} r ON r.post_id=p.id AND r.revision=p.revision".($all?'':' WHERE p.author_id=?')." ORDER BY p.updated_at DESC,p.id DESC LIMIT 100");$q->execute($all?[]:[$actor]);return $q->fetchAll(PDO::FETCH_ASSOC);
 }
 public function get(int $id,int $actor,bool $all):?array{
  $q=$this->db->prepare("SELECT p.*,r.payload FROM {$this->posts} p JOIN {$this->revisions} r ON r.post_id=p.id AND r.revision=p.revision WHERE p.id=?".($all?'':' AND p.author_id=?'));$q->execute($all?[$id]:[$id,$actor]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
 }
 public function export(int $id,int $actor,bool $approve):array{
  if(!$approve)throw new DomainException('permission');
  $p=$this->get($id,$actor,true);if(!$p||$p['state']!=='approved')throw new DomainException('not approved');
  return ['format'=>'twc.editorial.v1','id'=>(int)$p['id'],'revision'=>(int)$p['revision'],'author_id'=>(int)$p['author_id'],'slug'=>$p['slug'],'content'=>json_decode($p['payload'],true,512,JSON_THROW_ON_ERROR)];
 }
}
