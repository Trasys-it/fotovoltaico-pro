<?php
[$canDraft,$canReview,$canApprove]=editorialPermissions($a);
$store=editorialStore($pdo);$actor=(int)$a['id'];$ready=true;$rows=[];$selected=null;
try{$rows=$store->listing($actor,$canReview||$canApprove);$id=filter_var($_GET['post']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id)$selected=$store->get($id,$actor,$canReview||$canApprove);}catch(PDOException $ex){$ready=false;}
$fields=['title'=>'Titolo','excerpt'=>'Sommario','body'=>'Contenuto (testo semplice)','seo_title'=>'Titolo SEO','seo_description'=>'Descrizione SEO','sources'=>'Fonti e riferimenti'];
?>
<section class="panel"><h2>Post · TWC Editorial</h2>
<?php if(isset($_SESSION['post_notice'])):?><p role="status"><?=e($_SESSION['post_notice'])?></p><?php unset($_SESSION['post_notice']);endif;?>
<?php if(!$ready):?><p>Modulo non disponibile. L'amministratore operativo può inizializzare le tabelle dopo il checkpoint autorizzato.</p>
<?php if($canApprove):formStart();action('post_install','Inizializza archivio editoriale');endif;?>
<?php else:?><p>Le revisioni approvate sono esportabili; il rilascio sul sito è separato.</p>
<div class="audit-scroll"><table><thead><tr><th>Titolo</th><th>Stato</th><th>Revisione</th></tr></thead><tbody>
<?php foreach($rows as $row):$data=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);?>
<tr><td><a href="?section=posts&amp;post=<?=(int)$row['id']?>"><?=e($data['title'])?></a></td><td><?=e($row['state'])?></td><td><?=(int)$row['revision']?></td></tr>
<?php endforeach;?></tbody></table></div>
<?php if($canDraft):?><p><a href="?section=posts&amp;new=1">+ Nuovo post</a></p><?php endif;?>
<?php endif;?></section>
<?php if($ready&&$canDraft&&($_GET['new']??'')==='1'):?><section class="panel profile-forms"><h2>Nuovo post</h2><?php formStart();?><label>Slug<input name="slug" required maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*"></label>
<?php foreach($fields as $key=>$label):?><label><?=e($label)?><textarea name="<?=e($key)?>" rows="<?=$key==='body'?14:3?>" <?=$key==='body'||$key==='title'?'required':''?>></textarea></label><?php endforeach;action('post_create','Salva bozza');?></section><?php endif;?>
<?php if($selected):$data=json_decode($selected['payload'],true,512,JSON_THROW_ON_ERROR);$own=(int)$selected['author_id']===$actor;$hidden=function()use($selected){echo '<input type="hidden" name="post_id" value="'.(int)$selected['id'].'"><input type="hidden" name="revision" value="'.(int)$selected['revision'].'">';};?>
<section class="panel profile-forms"><h2><?=e($data['title'])?></h2><p><?=e($selected['slug'])?> · <?=e($selected['state'])?> · revisione <?=(int)$selected['revision']?></p>
<?php if($own&&$canDraft):formStart();$hidden();foreach($fields as $key=>$label):?><label><?=e($label)?><textarea name="<?=e($key)?>" rows="<?=$key==='body'?14:3?>"><?=e($data[$key]??'')?></textarea></label><?php endforeach;action('post_edit','Salva nuova revisione');else:foreach($fields as $key=>$label):?><h3><?=e($label)?></h3><div style="white-space:pre-wrap"><?=e($data[$key]??'')?></div><?php endforeach;endif;?>
<?php foreach(['submit'=>'Invia in revisione','review'=>'Conferma revisione','return'=>'Richiedi correzioni','approve'=>'Approva revisione'] as $op=>$label):try{\TWC\Editorial\Posts::transition($selected['state'],$op,$own,$canDraft,$canReview,$canApprove);if($own&&in_array($op,['review','approve'],true))continue;}catch(DomainException $ex){continue;}formStart();$hidden();action('post_'.$op,$label);endforeach;?>
<?php if($canApprove&&$selected['state']==='approved'):formStart();$hidden();action('post_export','Esporta revisione approvata');endif;?>
</section><?php endif;?>
