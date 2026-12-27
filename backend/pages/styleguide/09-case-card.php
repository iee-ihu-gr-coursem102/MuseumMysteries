<?php /* Styleguide · ενότητα 9: Κάρτα υπόθεσης. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     9. Κάρτα υπόθεσης
     ========================================================= -->
<section class="sg-section" id="case-card">
  <h2>Κάρτα υπόθεσης <code>.case-card .paperclip</code></h2>
  <p>Για τον κατάλογο και τα προφίλ. Όλη η κάρτα πατιέται· το href πρέπει να είναι ίδιο στο link του τίτλου και στο .case-card__cover.</p>

  <article class="case-card paper paper--kraft folder">
    <?= paperclip() ?>  <!-- μέσα στο article: πιάνει φάκελο + φωτογραφία -->
    <figure class="case-card__photo polaroid paper paper--white">
      <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κίτρινα και λευκά κρίνα, Willem van Leen (Rijksmuseum)">

      <figcaption>
        <h3 class="case-card__title"><a href="#">Θάνατος στο ατελιέ</a></h3>
      </figcaption>
    </figure>

    <div class="case-card__meta">
      <!-- Δυσκολία: 3 φακοί, οι «σβηστοί» με --off -->
      <span class="case-card__difficulty" aria-label="Δυσκολία: 2 από 3">
        <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
          <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
          <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <svg class="case-card__lens case-card__lens--off" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
          <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
        </svg>
      </span>

      <!-- Διάρκεια -->
      <span class="case-card__time">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
        </svg>
        20'
      </span>

      <!-- Είδος -->
      <span class="stamp case-card__stamp">ΦΟΝΟΣ</span>
    </div>

    <p class="case-card__rating">
      <span aria-hidden="true">★</span> 4.6 <span class="case-card__votes">(32)</span>
    </p>

    <!-- Κάνει όλη την κάρτα να πατιέται. Κρυφό από αναγνώστες οθόνης και Tab:
         αυτοί χρησιμοποιούν το link του τίτλου -->
    <a class="case-card__cover" href="#" tabindex="-1" aria-hidden="true"></a>
  </article>
</section>
