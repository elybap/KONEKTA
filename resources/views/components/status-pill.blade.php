@props(['status'=>'open'])
@php($class=strtolower(str_replace('_','-',str_replace(' ','-',$status))))
<span {{ $attributes->merge(['class'=>'status-pill '.($class==='in-progress'?'in-progress':($class==='resolved'?'resolved':''))]) }}>{{ str_replace('_',' ',ucfirst($status)) }}</span>
