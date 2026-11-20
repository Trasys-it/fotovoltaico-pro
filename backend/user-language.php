<?php
declare(strict_types=1);
function userLanguageSchema(PDO $pdo):void{
 $pdo->exec("CREATE TABLE IF NOT EXISTS fvp_user_languages (identity_type ENUM('technical','operational') NOT NULL,identity_id BIGINT UNSIGNED NOT NULL,language ENUM('it','en') NOT NULL,PRIMARY KEY(identity_type,identity_id)) ENGINE=InnoDB");
}
function userLanguageRead(PDO $pdo,string $type,int $id):string{
 try{userLanguageSchema($pdo);$q=$pdo->prepare('SELECT language FROM fvp_user_languages WHERE identity_type=? AND identity_id=?');$q->execute([$type,$id]);$l=$q->fetchColumn();return in_array($l,['it','en'],true)?$l:'auto';}catch(Throwable $e){error_log('TWC language preference unavailable');return 'auto';}
}
function userLanguageUse(PDO $pdo,string $type,int $id):string{
 $l=userLanguageRead($pdo,$type,$id);$GLOBALS['twc_user_language']=$l;header('Content-Language: '.webCoreLanguage());return $l;
}
function userLanguageSave(PDO $pdo,string $type,int $id,mixed $l):void{
 if(!in_array($type,['technical','operational'],true)||$id<1||!is_string($l)||!in_array($l,['auto','it','en'],true))throw new InvalidArgumentException('language');
 userLanguageSchema($pdo);
 if($l==='auto'){$q=$pdo->prepare('DELETE FROM fvp_user_languages WHERE identity_type=? AND identity_id=?');$q->execute([$type,$id]);}
 else{$q=$pdo->prepare('INSERT INTO fvp_user_languages (identity_type,identity_id,language) VALUES (?,?,?) ON DUPLICATE KEY UPDATE language=?');$q->execute([$type,$id,$l,$l]);}
}
function userLanguageForm(string $selected):void{
 echo '<section class="panel profile-forms"><h2>'.te('Lingua del backend').'</h2>';formStart();echo '<label>'.te('Lingua del backend').'<select name="language">';
 foreach(['auto'=>tr('Automatico (lingua del browser)'),'it'=>'Italiano','en'=>'English'] as $id=>$label)echo '<option value="'.e($id).'"'.($selected===$id?' selected':'').'>'.e($label).'</option>';
 echo '</select></label>';action('user_language_save','Salva lingua');echo '</section>';
}
function userLanguageChange(PDO $pdo,string $type,int $id):string{
 try{userLanguageSave($pdo,$type,$id,$_POST['language']??null);return 'Lingua aggiornata.';}catch(InvalidArgumentException $e){return 'Preferenza non valida.';}catch(Throwable $e){error_log('TWC language preference save failed');return 'Preferenza lingua temporaneamente non disponibile.';}
}
