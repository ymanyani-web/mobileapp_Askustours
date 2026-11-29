<?php
if(PHP_SAPI!=='cli')exit(2);
require dirname(__DIR__).'/includes/chauffeur_enquiries.php';
$checks=0;function check($v){global $checks;if(!$v)throw new RuntimeException('Check '.($checks+1));$checks++;}
function rejects(callable $f){try{$f();}catch(DomainException){return true;}return false;}
$b=['city'=>'madrid','journey'=>'airport','direction'=>'arrival','pickup'=>'Test airport','destination'=>'Test hotel','departure'=>gmdate('Y-m-d\TH:i:s\Z',time()+3*86400),'passengers'=>2,'bags'=>2,'hours'=>null,'flight'=>'','notes'=>'','vehiclePreference'=>'recommend','returnDeparture'=>null];
check(chauffeur_validate($b)['flight']==='');
foreach([['status','confirmed'],['passengers',0],['bags',21],['departure','bad'],['departure','2030-13-01T10:00:00Z'],['journey','admin'],['pickup',''],['notes',str_repeat('a',1501)],['returnDeparture',$b['departure']],['vehiclePreference','invented']] as [$key,$value])check(rejects(fn()=>chauffeur_validate(array_replace($b,[$key=>$value]))));
foreach(['new','in_review','accepted','confirmed','completed','cancelled'] as $state)check(!chauffeur_transition($state,'confirmed',true));
check(chauffeur_transition('proposal_sent','accepted',true));check(chauffeur_transition('awaiting_acceptance','accepted',true));check(!chauffeur_transition('confirmed','proposal_sent',false));check(!chauffeur_transition('new','confirmed',false));check(chauffeur_transition('new','proposal_sent',false));check(chauffeur_transition('accepted','confirmed',false));check(chauffeur_transition('confirmed','completed',false));check(!chauffeur_transition('cancelled','new',false));
check(rejects(fn()=>chauffeur_validate(array_replace($b,['journey'=>'hourly','hours'=>0]))));
check(chauffeur_validate(array_replace($b,['journey'=>'hourly','hours'=>8,'destination'=>'']))['hours']===8);
check(count(chauffeur_states())===8);
$p=['workflow'=>'proposal_sent','proposal'=>['version'=>2,'amountMinor'=>15000,'currency'=>'EUR','terms'=>'Synthetic terms','expiresAt'=>gmdate('c',time()+3600)]];
$before=$p;$checkout=chauffeur_checkout_proposal($p,4,4,2);
check($p===$before);check($checkout['paymentAvailable']===false);check($checkout['paymentStatus']==='notCollected');check($checkout['unavailableReason']==='REDSYS_NOT_CONFIGURED');check($checkout['proposal']['amountMinor']===15000);
check(rejects(fn()=>chauffeur_checkout_proposal($p,4,3,2)));check(rejects(fn()=>chauffeur_checkout_proposal($p,4,4,1)));
$p['proposal']['expiresAt']=gmdate('c',time()-1);check(rejects(fn()=>chauffeur_checkout_proposal($p,4,4,2)));
$p['proposal']['expiresAt']=gmdate('c',time()+3600);$p['workflow']='cancelled';check(rejects(fn()=>chauffeur_checkout_proposal($p,4,4,2)));
$now=1700000000;$departure=gmdate('c',$now+10*86400);
check(chauffeur_proposal_expiry($departure,30,2,$now)===$now+8*86400);
check(chauffeur_proposal_expiry($departure,1,2,$now)===$now+8*86400);
check(rejects(fn()=>chauffeur_proposal_expiry(gmdate('c',$now+86400),7,2,$now)));
check(rejects(fn()=>chauffeur_proposal_expiry($departure,7,0,$now)));
foreach([6,12,24,48] as $hours){$p=['request'=>['departure'=>$departure],'proposal'=>['cancellationAdvanceHours'=>$hours,'paymentAdvanceDays'=>2,'expiresAt'=>gmdate('c',$now+20*86400)]];check(chauffeur_cancellation_deadline($p)===$now+10*86400-$hours*3600);check(strtotime(chauffeur_effective_proposal($p)['expiresAt'])===$now+8*86400);}
check(chauffeur_cancellation_deadline(['request'=>['departure'=>$departure]])===$now+10*86400);
echo "$checks chauffeur validation and transition checks passed.\n";
