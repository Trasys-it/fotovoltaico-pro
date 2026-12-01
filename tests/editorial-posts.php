<?php
declare(strict_types=1);
require __DIR__.'/../backend/rbac-core.php';
require __DIR__.'/../backend/editorial-adapter.php';
use TWC\Editorial\Posts;
function expect(bool $ok):void{if(!$ok)throw new RuntimeException('assertion failed');}
function denied(callable $fn):void{try{$fn();}catch(DomainException|InvalidArgumentException $ex){return;}throw new RuntimeException('unexpected permission');}
expect(editorialAccess('editor'));expect(editorialAccess('editorial_manager'));expect(editorialAccess('operational_admin'));expect(!editorialAccess('technical_admin'));expect(!editorialAccess('cashier'));
expect(editorialPermissions(['role_id'=>'editor'])===[true,false,false]);
expect(Posts::transition('draft','submit',true,true,false,false)==='review');
expect(Posts::transition('review','review',false,false,true,false)==='reviewed');
expect(Posts::transition('reviewed','approve',false,false,false,true)==='approved');
expect(Posts::transition('approved','edit',true,true,false,false)==='draft');
denied(fn()=>Posts::transition('draft','approve',false,false,true,true));
denied(fn()=>Posts::transition('draft','edit',false,true,false,false));
denied(fn()=>Posts::transition('review','review',false,true,false,false));
denied(fn()=>Posts::content(['title'=>'','body'=>'test']));
expect(Posts::content(['title'=>' Test ','body'=>'<script>test</script>'])['body']==='<script>test</script>');
echo "Editorial policy checks passed\n";
