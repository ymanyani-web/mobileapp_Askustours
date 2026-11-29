<?php
// A projection of existing agency audit events and published offers, not a
// second messaging system. Read receipts live in the owner's private profile.
function notification_item(string $source,string $type,array|string $title,array|string $body,string $target,string $targetId,?string $date=null,?array $offer=null):array {
 return ['id'=>hash('sha256',$source),'type'=>$type,'title'=>$title,'body'=>$body,'target'=>$target,'targetId'=>$targetId,'createdAt'=>$date,'offer'=>$offer];
}
function notification_events(array $u):array {
 $items=[];$uid=$u['id'];
 $s=db()->prepare("SELECT a.id,a.details_json,a.entity_id,a.created_at FROM audit_log a JOIN trip_requests t ON t.id=a.entity_id WHERE t.user_id=? AND a.entity_type='trip_request' AND a.action='chauffeur.workflow_changed' AND a.admin_id IS NOT NULL ORDER BY a.id DESC LIMIT 80");$s->execute([$uid]);
 $labels=['in_review'=>['es'=>'Estamos preparando tu propuesta','en'=>'We are preparing your proposal','ar'=>'نقوم بإعداد عرضك'],'proposal_sent'=>['es'=>'Tienes una propuesta disponible','en'=>'Your proposal is available','ar'=>'عرضك متاح الآن'],'awaiting_acceptance'=>['es'=>'Tu propuesta está disponible','en'=>'Your proposal is available','ar'=>'عرضك متاح الآن'],'confirmed'=>['es'=>'Servicio confirmado','en'=>'Service confirmed','ar'=>'تم تأكيد الخدمة'],'completed'=>['es'=>'Servicio finalizado','en'=>'Service completed','ar'=>'اكتملت الخدمة'],'cancelled'=>['es'=>'Solicitud cancelada','en'=>'Request cancelled','ar'=>'تم إلغاء الطلب']];
 foreach($s->fetchAll() as $row){$to=decoded($row['details_json'])['to']??'';if(!isset($labels[$to]))continue;$items[]=notification_item('audit:'.$row['id'],'request',$labels[$to],['es'=>'Abre tu solicitud para ver los detalles.','en'=>'Open your request for details.','ar'=>'افتح طلبك للاطلاع على التفاصيل.'],'chauffeur',$row['entity_id'],iso($row['created_at']));}
 $s=db()->prepare("SELECT a.id,a.details_json,a.entity_id,a.created_at,a.action FROM audit_log a JOIN reservations r ON r.id=a.entity_id WHERE (r.customer_user_id=? OR r.partner_user_id=?) AND a.entity_type='reservation' AND a.action IN ('reservation.status_changed','reservation.assignment_changed') ORDER BY a.id DESC LIMIT 80");$s->execute([$uid,$uid]);
 foreach($s->fetchAll() as $row)$items[]=notification_item('audit:'.$row['id'],'booking',['es'=>'Actualización de tu reserva','en'=>'Booking update','ar'=>'تحديث الحجز'],['es'=>'La agencia ha actualizado tu servicio. Consulta los detalles de tu reserva.','en'=>'The agency has updated your service. View your booking details.','ar'=>'قامت الوكالة بتحديث خدمتك. اطّلع على تفاصيل حجزك.'],'reservation',$row['entity_id'],iso($row['created_at']));
 if($u['role']==='partner'||!empty($u['partner_intent'])){$s=db()->prepare('SELECT profile_json FROM partner_profiles WHERE user_id=?');$s->execute([$uid]);$profile=decoded($s->fetchColumn()?:'{}');foreach(($profile['_notifications']??[]) as $n)$items[]=notification_item('partner:'.$n['id'],'professional',['es'=>'Novedades de tu perfil profesional','en'=>'Professional profile update','ar'=>'تحديث الملف المهني'],(string)($n['message']??''),'professional',(string)($n['target']??''),$n['createdAt']??null);}
 foreach(home_featured_offers() as $offer){$content=array_intersect_key($offer,array_flip(['id','title','description','imageUrl','linkUrl','destination']));$items[]=notification_item('offer:'.encoded($content),'offer',$offer['title']??['es'=>'Oferta Ask Us','en'=>'Ask Us offer','ar'=>'عرض Ask Us'],$offer['description']??'','offer',$offer['id'],null,$offer);}
 usort($items,fn($a,$b)=>strcmp($b['createdAt']??'',$a['createdAt']??'')?:strcmp($a['id'],$b['id']));return array_slice($items,0,100);
}
function notification_feed(array $u):array {
 $profile=decoded($u['profile_json']);$read=array_fill_keys((array)($profile['_notificationReadIds']??[]),true);$hidden=array_fill_keys((array)($profile['_notificationDismissedIds']??[]),true);$items=array_values(array_filter(notification_events($u),fn($item)=>!isset($hidden[$item['id']])));$count=0;
 foreach($items as &$item){$item['read']=isset($read[$item['id']]);if(!$item['read'])$count++;}unset($item);
 return ['items'=>$items,'unreadCount'=>$count];
}
function notification_mark_read(array $u,array $ids,bool $dismiss=false):void {
 $receipt=$dismiss ? '_notificationDismissedIds' : '_notificationReadIds';
 if(count($ids)>100||array_filter($ids,fn($id)=>!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id)))fail(422,'VALIDATION_ERROR','Invalid notification IDs.');
 $known=array_column(notification_events($u),'id');if(array_diff($ids,$known))fail(404,'NOT_FOUND','Notification not found.');
 db()->beginTransaction();try{
  $s=db()->prepare('SELECT profile_json FROM users WHERE id=? FOR UPDATE');$s->execute([$u['id']]);$p=decoded($s->fetchColumn());
  $read=array_slice(array_values(array_unique([...(array)($p[$receipt]??[]),...$ids])),-500);
  db()->prepare("UPDATE users SET profile_json=JSON_SET(profile_json,?,JSON_EXTRACT(?, '$')) WHERE id=?")->execute(['$.'.$receipt,encoded($read),$u['id']]);
  db()->commit();
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
