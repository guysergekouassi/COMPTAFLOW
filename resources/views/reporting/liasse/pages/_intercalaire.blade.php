{{-- Cadre double et texte vert centré des intercalaires (cotes du modèle, px à 80 dpi / 3.15). --}}
@php $mm = fn ($px) => round($px / 3.15, 2); @endphp
<div class="lf-abs" style="left:{{ $mm(46) }}mm; top:{{ $mm(101) }}mm; width:{{ $mm(572) }}mm; height:{{ $mm(742) }}mm; border:0.6mm solid #000;"></div>
<div class="lf-abs" style="left:{{ $mm(50) }}mm; top:{{ $mm(105) }}mm; width:{{ $mm(564) }}mm; height:{{ $mm(734) }}mm; border:0.25mm solid #000;"></div>
<div class="lf-abs lf-titre {{ !empty($calibri) ? 'lf-cal' : '' }}" style="left:{{ $mm(60) }}mm; width:{{ $mm(544) }}mm; top:{{ $mm(402) }}mm; font-size:{{ !empty($calibri) ? 12.4 : 9.4 }}pt; line-height:1.3; white-space:normal;">{!! $texte !!}</div>
