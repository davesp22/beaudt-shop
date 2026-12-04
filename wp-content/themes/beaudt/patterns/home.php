<?php
/**
 * Title: Accueil Beaud't
 * Slug: beaudt/home
 * Categories: featured
 * Inserter: no
 * Description: Page d'accueil de la boutique : accroche, nouveautés, collections, étapes, sur mesure.
 */
$img = static fn(string $file): string => esc_url(get_theme_file_uri('assets/images/' . $file));
?>
<!-- wp:group {"align":"full","className":"beaudt-hero","backgroundColor":"cream","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-hero has-cream-background-color has-background"><!-- wp:columns {"verticalAlignment":"center","className":"beaudt-hero-columns"} -->
<div class="wp-block-columns are-vertically-aligned-center beaudt-hero-columns"><!-- wp:column {"verticalAlignment":"center","width":"52%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:52%"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Atelier Press On Nails · Belfaux</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"beaudt-hero-title"} -->
<h1 class="wp-block-heading beaudt-hero-title">Ton style, sur mesure</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"beaudt-lead"} -->
<p class="beaudt-lead">Des ongles de qualité salon, peints à la main, réutilisables et livrés chez toi. Choisis ta forme, ta longueur et ton design : je m’occupe de créer ton set unique.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/boutique/">Découvrir la boutique</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/sur-mesure/">Créer mon set sur mesure</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"48%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:48%"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"beaudt-hero-image"} -->
<figure class="wp-block-image size-full beaudt-hero-image"><img src="<?php echo $img('set-christmas-spirit.jpg'); ?>" alt="Set de Press On Nails Christmas Spirit, rose et rouge avec flocons et nœuds peints à la main"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-reassurance","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-reassurance"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph -->
<p><strong>Peints à la main</strong><br>Chaque set est réalisé à l’atelier.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph -->
<p><strong>Réutilisables</strong><br>Avec un peu de soin, ton set se porte plusieurs fois.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph -->
<p><strong>Livraison ou retrait</strong><br>Envoi par la poste en Suisse ou retrait à Belfaux.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph -->
<p><strong>Paiement simple</strong><br>TWINT ou QR-facture, en CHF.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Fraîchement sortis de l’atelier</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Nouveautés</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[products limit="4" columns="4" orderby="date" order="DESC" visibility="visible"]
<!-- /wp:shortcode -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/boutique/">Voir toute la boutique</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-collections","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-collections"><!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Les collections</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[product_categories number="6" parent="0" columns="3" hide_empty="1"]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-steps","backgroundColor":"cream","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-steps has-cream-background-color has-background"><!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Comment commander ton set ?</h2>
<!-- /wp:heading -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"beaudt-step-number"} -->
<p class="beaudt-step-number">01</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Mesure</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Consulte le <a href="/guide-des-tailles/">guide des tailles</a> ou commande un kit de tailles. C’est l’étape clé pour des ongles qui tiennent parfaitement.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"beaudt-step-number"} -->
<p class="beaudt-step-number">02</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Choisis</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Forme, longueur, couleur, nail art… Pour une création sur mesure, envoie-moi une photo d’inspiration.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"beaudt-step-number"} -->
<p class="beaudt-step-number">03</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Reçois</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Ton set part par la poste, ou tu passes le récupérer à l’institut. Tu n’as plus qu’à le poser toi-même.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"beaudt-rounded"} -->
<figure class="wp-block-image size-full beaudt-rounded"><img src="<?php echo $img('set-summer-vibes.jpg'); ?>" alt="Set de Press On Nails Summer Vibes, orange vif avec fleurs blanches peintes à la main"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Création sur mesure</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Un set qui n’existe qu’une fois</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Une idée, une photo Pinterest, une tenue pour un mariage ? Décris-moi ton envie : forme, longueur, couleurs, déco. Je crée ton set à la main, à tes tailles.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/sur-mesure/">Demander un set sur mesure</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
