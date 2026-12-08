<?php
namespace Drupal\meck_aq_data_widgets;
/** Retrieval metadata is never an observation timestamp. */
final class Timing {
 public static function view(string $state,?int $fetched,?int $checked,int $now,string $disposition):array {
  // #570 (Mike, Dec. 7, 2026): AP style, "Dec. 7, 1:20 a.m." (the year only when not this year).
  $format=static fn(?int $t):?string=>$t===NULL?NULL:\Drupal\meck_component_base\ApDate::stamp($t,'America/New_York',$now);
  $iso=static fn(?int $t):?string=>$t===NULL?NULL:(new \DateTimeImmutable('@'.$t))->setTimezone(new \DateTimeZone('America/New_York'))->format('c');
  $age=$fetched===NULL?NULL:max(0,$now-$fetched);$minutes=$age===NULL?NULL:(int)floor($age/60);
  $ageText=$minutes===NULL?'Unknown':($minutes===0?'less than 1 minute':($minutes.' minute'.($minutes===1?'':'s')));
  $note=match($disposition){'cache'=>'Using cached results; no new source check.','backoff'=>'Source retry is delayed by the five-minute backoff; no new source check.','busy'=>'Another source check is in progress; displayed readings may be unchanged.','failed'=>'Source request failed.','source'=>'Source checked; readings may be unchanged.',default=>'Source check time has not been recorded.'};
  return ['checked'=>$checked,'fetched'=>$fetched,'cache_age'=>$age,'checked_text'=>$format($checked),'fetched_text'=>$format($fetched),'checked_iso'=>$iso($checked),'fetched_iso'=>$iso($fetched),'age_text'=>$ageText,'disposition'=>$disposition,'state'=>$state,'note'=>$note];
 }
}
