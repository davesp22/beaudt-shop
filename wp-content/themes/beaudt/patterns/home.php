<?php
/**
 * Title: Accueil Beaud't
 * Slug: beaudt/home
 * Categories: featured
 * Inserter: no
 * Description: Page d'accueil : accroche en éventail, nouveautés, collections, étapes, sur mesure, portfolio, Instagram.
 */
$img = static fn(string $file): string => esc_url(get_theme_file_uri('assets/images/' . $file));
?>
<!-- wp:group {"align":"full","className":"beaudt-hero","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-hero"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"52%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:52%"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Atelier Press On Nails</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"beaudt-hero-title beaudt-gradient-text"} -->
<h1 class="wp-block-heading beaudt-hero-title beaudt-gradient-text">Ton style,<br>sur mesure ✨</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"beaudt-lead"} -->
<p class="beaudt-lead">Des ongles de qualité salon, peints à la main, réutilisables et livrés chez toi. Choisis ta forme, ta longueur et ton design : je m’occupe de créer ton set unique.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/boutique/">Découvrir les sets</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/sur-mesure/">Créer mon set sur mesure</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:list {"className":"beaudt-badges"} -->
<ul class="wp-block-list beaudt-badges"><!-- wp:list-item -->
<li>Peints à la main</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Réutilisables</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Livraison ou retrait à Belfaux</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>TWINT ou QR-facture</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"48%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:48%"><!-- wp:html -->
<div class="beaudt-fan">
<figure class="is-back-left"><img src="<?php echo $img('set-cherry.webp'); ?>" alt="Set Cherry : french rouge et cerises peintes à la main" loading="eager"></figure>
<figure class="is-back-right"><img src="<?php echo $img('set-elegance-fetes.webp'); ?>" alt="Set Élégance et Fêtes : rouge pailleté et nœud" loading="eager"></figure>
<figure class="is-front"><img src="<?php echo $img('set-christmas-spirit.webp'); ?>" alt="Set Christmas Spirit : rose et rouge avec flocons et nœuds" loading="eager" fetchpriority="high"></figure>
</div>
<!-- /wp:html --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-reveal","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-reveal"><!-- wp:group {"className":"beaudt-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-section-head"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Fraîchement sortis de l’atelier</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Les nouveautés</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"beaudt-section-sub"} -->
<p class="beaudt-section-sub">Chaque set est unique, peint à la main et prêt à poser chez toi.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:beaudt/woo {"shortcode":"products limit=4 columns=4 orderby=date order=DESC visibility=visible"} /-->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/boutique/">Voir toute la boutique</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-collections beaudt-reveal","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-collections beaudt-reveal"><!-- wp:group {"className":"beaudt-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-section-head"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Collections</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Trouve ton style</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:beaudt/woo {"shortcode":"product_categories number=6 parent=0 columns=3 hide_empty=1"} /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-reveal","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-reveal"><!-- wp:group {"className":"beaudt-steps-panel","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-steps-panel"><!-- wp:group {"className":"beaudt-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-section-head"><!-- wp:heading {"className":"beaudt-section-title beaudt-gradient-text"} -->
<h2 class="wp-block-heading beaudt-section-title beaudt-gradient-text">Comment commander ton set ?</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"beaudt-step-number"} -->
<p class="beaudt-step-number">1</p>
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
<p class="beaudt-step-number">2</p>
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
<p class="beaudt-step-number">3</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Reçois</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Ton set part par la poste, ou tu passes le récupérer à Belfaux. Tu n’as plus qu’à le poser toi-même.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/guide-des-tailles/">Trouver mes tailles</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-reveal","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-reveal"><!-- wp:group {"className":"beaudt-glass beaudt-custom","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-glass beaudt-custom"><!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"45%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo $img('set-summer-vibes.webp'); ?>" alt="Set Summer Vibes : orange vif avec fleurs blanches peintes à la main"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"55%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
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
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/sur-mesure/">Demander mon set</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-reveal","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-reveal"><!-- wp:group {"className":"beaudt-section-head","layout":{"type":"default"}} -->
<div class="wp-block-group beaudt-section-head"><!-- wp:paragraph {"className":"beaudt-eyebrow"} -->
<p class="beaudt-eyebrow">Portfolio</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"beaudt-section-title"} -->
<h2 class="wp-block-heading beaudt-section-title">Les réalisations de Tiphaine</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"beaudt-section-sub"} -->
<p class="beaudt-section-sub">Gel, semi-permanent et nail art à main levée, réalisés à l’institut. Touche une photo pour l’agrandir.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="beaudt-gallery">
<figure><img src="<?php echo $img('portfolio-lila.webp'); ?>" alt="Ongles lilas avec motifs dorés" loading="lazy"></figure>
<figure><img src="<?php echo $img('portfolio-juillet-1.webp'); ?>" alt="Ongles amande roses à cœurs bordeaux" loading="lazy"></figure>
<figure><img src="<?php echo $img('portfolio-halloween.webp'); ?>" alt="Nail art Halloween noir, rose et rouge" loading="lazy"></figure>
<figure><img src="<?php echo $img('portfolio-juillet-2.webp'); ?>" alt="Ongles roses à points bordeaux, au bord du lac" loading="lazy"></figure>
<figure><img src="<?php echo $img('portfolio-noel.webp'); ?>" alt="Nuancier de vernis et capsules de Noël" loading="lazy"></figure>
</div>
<!-- /wp:html --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"beaudt-section beaudt-insta beaudt-reveal","layout":{"type":"constrained","contentSize":"720px"}} -->
<div class="wp-block-group alignfull beaudt-section beaudt-insta beaudt-reveal"><!-- wp:heading {"className":"beaudt-section-title beaudt-gradient-text"} -->
<h2 class="wp-block-heading beaudt-section-title beaudt-gradient-text">Les nouveautés arrivent d’abord sur Instagram</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"beaudt-section-sub"} -->
<p class="beaudt-section-sub">Coulisses de l’atelier, sets en préparation et éditions limitées.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://www.instagram.com/beaudt_institut/" target="_blank" rel="noreferrer noopener">Suivre @beaudt_institut</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
