<?php
/**
 * Κοινά SVG της εφαρμογής (λουκέτο, συνδετήρας).
 *
 * svg_defs() μπαίνει ΜΙΑ φορά στη σελίδα, αμέσως μετά το <body> (το κάνει ήδη το header.php):
 * έχει τα gradients και τα σχήματα που χρησιμοποιούν τα υπόλοιπα, ώστε να μην επαναλαμβάνονται id.
 *
 * Χρήση σε σελίδα:   <?= padlock() ?>   <?= padlock(true) ?>   <?= paperclip() ?>
 */

/** Κρυφό <svg> με τα κοινά gradients/σχήματα. Μία φορά ανά σελίδα. */
function svg_defs(): string
{
    return <<<'SVG'
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <!-- Ορείχαλκος λουκέτου: φως πάνω, σκοτεινιάζει προς τα κάτω -->
    <linearGradient id="svg-brass" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#f3d27a"/>
      <stop offset=".35" stop-color="#d9a441"/>
      <stop offset=".8" stop-color="#a8761f"/>
      <stop offset="1" stop-color="#7d5512"/>
    </linearGradient>
    <!-- Σκιά στα πλάγια του σώματος: δίνει όγκο -->
    <linearGradient id="svg-brass-side" x1="0" x2="1">
      <stop offset="0" stop-color="#000" stop-opacity=".35"/>
      <stop offset=".18" stop-color="#000" stop-opacity="0"/>
      <stop offset=".82" stop-color="#000" stop-opacity="0"/>
      <stop offset="1" stop-color="#000" stop-opacity=".4"/>
    </linearGradient>
    <!-- Σχήμα συνδετήρα -->
    <path id="svg-clip-shape" d="M12 46 V14 a3 3 0 0 0 -6 0 V58 a5 5 0 0 0 10 0 V8 a7 7 0 0 0 -14 0 V60"/>
  </defs>
</svg>
SVG;
}

/** Ορειχάλκινο λουκέτο. $open = true: ο κρίκος σηκωμένος (ξεκλείδωσε). */
function padlock(bool $open = false): string
{
    $class = 'padlock' . ($open ? ' padlock--open' : '');
    return <<<SVG
<svg class="{$class}" aria-hidden="true" width="56" height="72" viewBox="0 0 56 72">
  <!-- Κρίκος: σκούρο περίγραμμα + ατσάλι + γυαλάδα. Το δεξί πόδι είναι μακρύ: μένει μέσα όταν ανοίγει -->
  <g class="padlock__shackle">
    <path d="M14 34 V20 a14 14 0 0 1 28 0 V46" fill="none" stroke="#5d6066" stroke-width="7" stroke-linecap="round"/>
    <path d="M14 34 V20 a14 14 0 0 1 28 0 V46" fill="none" stroke="#a9acb2" stroke-width="5" stroke-linecap="round"/>
    <path d="M12.6 33 V20 a15 15 0 0 1 14 -14.8" fill="none" stroke="#eef0f3" stroke-width="1.4" stroke-linecap="round"/>
  </g>
  <!-- Σώμα: ορείχαλκος, σκιά στα πλάγια, ανοιχτό λούκι στην άκρη, σκούρο περίγραμμα -->
  <rect x="2" y="30" width="52" height="40" rx="6" fill="url(#svg-brass)"/>
  <rect x="2" y="30" width="52" height="40" rx="6" fill="url(#svg-brass-side)"/>
  <rect x="2.75" y="30.75" width="50.5" height="38.5" rx="5.5" fill="none" stroke="#fff4cc" stroke-opacity=".55" stroke-width="1.5"/>
  <rect x="2" y="30" width="52" height="40" rx="6" fill="none" stroke="#6b470d"/>
  <!-- Πριτσίνια -->
  <circle cx="9" cy="37" r="1.6" fill="#7d5512"/><circle cx="9.4" cy="36.6" r=".6" fill="#fff3c4"/>
  <circle cx="47" cy="37" r="1.6" fill="#7d5512"/><circle cx="47.4" cy="36.6" r=".6" fill="#fff3c4"/>
  <!-- Κλειδαρότρυπα -->
  <circle cx="28" cy="47" r="5.5" fill="#2b1c06"/>
  <path d="M25.5 50 h5 l1.5 10 h-8 Z" fill="#2b1c06"/>
</svg>
SVG;
}

/** Συνδετήρας για polaroid (μπαίνει μέσα στο <figure class="polaroid">). */
function paperclip(): string
{
    return <<<'SVG'
<svg class="paperclip" aria-hidden="true" width="18" height="70" viewBox="0 0 18 70">
  <use href="#svg-clip-shape" fill="none" stroke="#5f6267" stroke-width="2.4" stroke-linecap="round"/>
  <use href="#svg-clip-shape" fill="none" stroke="#c9ccd1" stroke-width="1.6" stroke-linecap="round"/>
  <use href="#svg-clip-shape" fill="none" stroke="#fff" stroke-opacity=".8" stroke-width=".5" stroke-linecap="round" transform="translate(-.4 -.3)"/>
</svg>
SVG;
}
