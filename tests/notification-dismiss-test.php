<?php
if(PHP_SAPI!=='cli')exit(2);
function decoded($v){return json_decode($v?:'{}',true)?:[];}
function encoded($v){return json_encode($v);}
function iso($v){return $v;}
function home_featured_offers(){return [];}
function fail($status,$code,$message){throw new DomainException($code,$status);}
class NoticeDb {
 public $profiles=['one'=>'{}','two'=>'{}']; public $transaction=false; public $locked=false;
 function prepare($sql){return new NoticeStatement($this,$sql);}
 function beginTransaction(){$this->transaction=true;}
 function inTransaction(){return $this->transaction;}
 function commit(){$this->transaction=false;}
 function rollBack(){$this->transaction=false;}
}
class NoticeStatement {
 public $args=[];
 function __construct(public $db,public $sql){}
 function execute($args){$this->args=$args;if(str_contains($this->sql,'FOR UPDATE'))$this->db->locked=true;
 if(str_starts_with($this->sql,'UPDATE users')){$p=decoded($this->db->profiles[$args[2]]);$p[substr($args[0],2)]=decoded($args[1]);$this->db->profiles[$args[2]]=encoded($p);}}
 function fetchColumn(){return $this->db->profiles[$this->args[0]];}
 function fetchAll(){return str_contains($this->sql,'JOIN trip_requests')?[['id'=>$this->args[0]==='one'?1:2,'details_json'=>'{"to":"in_review"}','entity_id'=>'trip','created_at'=>'2026-11-29T00:00:00Z']]:[];}
}
$db=new NoticeDb();function db(){global $db;return $db;}
require dirname(__DIR__).'/api/notifications.php';
function check($v){if(!$v)throw new RuntimeException('Notification check failed');}
$one=['id'=>'one','role'=>'customer','profile_json'=>'{}'];$two=['id'=>'two','role'=>'customer','profile_json'=>'{}'];
$feed=notification_feed($one);$id=$feed['items'][0]['id'];check($feed['unreadCount']===1);
try{notification_mark_read($two,[$id],true);throw new RuntimeException('Cross-owner deletion allowed');}catch(DomainException $e){check($e->getCode()===404);}
try{notification_mark_read($one,['invalid'],true);throw new RuntimeException('Invalid ID allowed');}catch(DomainException $e){check($e->getCode()===422);}
notification_mark_read($one,[$id],true);check($db->locked);$one['profile_json']=$db->profiles['one'];check(notification_feed($one)===['items'=>[],'unreadCount'=>0]);check(count(notification_feed($two)['items'])===1);
notification_mark_read($one,[$id],true);$one['profile_json']=$db->profiles['one'];check(count(decoded($one['profile_json'])['_notificationDismissedIds'])===1);
echo "Notification dismissal: ownership, validation, persistence, count and idempotency passed.\n";
