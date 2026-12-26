<?php
/**
 * Plugin Name: LMEDIA, articles publiés dans le journal
 * Description: Un article accepté et publié par un professeur paraît tout de suite dans le journal : sa page (/articles/?n=…), sa carte sur les deux unes et la liste des articles. Le reste de l'espace de rédaction demeure privé.
 * Version: 1.2
 *
 * À placer dans redaction/wp-content/mu-plugins/, à côté de lmedia-articles.php et de lmedia-cours.php, dont il reprend des fonctions.
 * La page publique est articles/index.php, à la racine du journal, avec modele-ar.html et modele-fr.html.
 * Un article est public à deux conditions : il est « publié » dans WordPress ET il porte la donnée _lmedia_journal (date de parution), posée par le bouton du professeur. Un article accepté auparavant ne paraît donc pas tout seul.
 */

defined( 'ABSPATH' ) || exit;

const LMJ_DATE      = '_lmedia_journal';   // date de parution dans le journal
const LMJ_SIGNATURE = '_lmedia_signature'; // signature de l'article ; gardée aussi, par langue, pour le prochain article de l'auteur
const LMJ_PAGE      = '_lmedia_page';      // article déjà mis en page à la main : nom de sa page, par exemple mohammed-dsm-ar.html
const LMJ_UNE       = 5;                   // nombre de petites cartes dans la colonne de la une
const LMJ_VIGNETTES = 3;                   // nombre de grandes vignettes sous « Vrai ou faux », et de vignettes sous « Vidéos »
const LMJ_VIDEOS    = false;               // true : les vidéos ont leur place sous « Vidéos » (demande la nouvelle une complète)
const LMJ_MOJO      = 6;                   // nombre de vidéos verticales dans la rangée MoJo

/* Qui publie : chaque professeur, les articles qui lui ont été envoyés et ceux envoyés sans choix de professeur ; l'administrateur et ces comptes, tous les articles. */
const LMJ_RESPONSABLES = array( 'hassan.habibi' );
function lmj_responsable() {
	return current_user_can( 'manage_options' ) || in_array( wp_get_current_user()->user_login, LMJ_RESPONSABLES, true );
}
function lmj_peut_publier( $p ) {
	if ( ! current_user_can( 'publish_posts' ) || ! current_user_can( 'edit_others_posts' ) ) {
		return false;
	}
	return lmj_responsable() || in_array( (int) get_post_meta( $p->ID, LMA_PROF, true ), array( 0, get_current_user_id() ), true );
}

function lmj_t( $cle, $l ) {
	static $t = array(
		'accueil'  => array( 'الرئيسية', 'Accueil' ),
		'tous'     => array( 'جميع المقالات', 'Tous les articles' ),
		'aucun'    => array( 'لا توجد مقالات منشورة بعد.', 'Aucun article publié pour le moment.' ),
		'etudiant' => array( 'عمل طلابي', 'Travail étudiant' ),
		'en_ar'    => array( '', 'En arabe' ),
		'en_fr'    => array( 'بالفرنسية', '' ),
		'publie'   => array( 'نُشر يوم', 'Publié le' ),
		'par'      => array( '', 'Par ' ),
		'partager' => array( 'شارك', 'Partager' ),
		'copier'   => array( 'نسخ الرابط', 'Copier le lien' ),
		'copie'    => array( 'تم نسخ الرابط', 'Lien copié' ),
		'video'    => array( 'مشاهدة الفيديو', 'Voir la vidéo' ),
		'derniere' => array( 'آخر فيديو للطلبة', 'Dernière vidéo des étudiants' ),
		'lire'     => array( 'اقرأ المقال ←', 'Lire l’article →' ),
		'le7tv'    => array( 'قناة Le7tv على يوتيوب', 'La chaîne Le7tv sur YouTube' ),
		'absent'   => array( 'هذا المقال غير متاح.', 'Cet article n’est pas disponible.' ),
		'absent_t' => array( 'ربما سُحب من الجريدة، أو أن الرابط غير صحيح.', 'Il a peut-être été retiré du journal, ou le lien est incorrect.' ),
	);
	return $t[ $cle ][ 'fr' === $l ? 1 : 0 ];
}

/* ---------- État d'un article ---------- */
function lmj_en_ligne( $p ) {
	return $p && 'post' === $p->post_type && 'publish' === $p->post_status && '' === $p->post_password && get_post_meta( $p->ID, LMJ_DATE, true );
}
function lmj_a_la_main( $p ) { return (string) get_post_meta( $p->ID, LMJ_PAGE, true ); }
function lmj_langue( $p ) { return function_exists( 'pll_get_post_language' ) && 'ar' === pll_get_post_language( $p->ID ) ? 'ar' : 'fr'; }
function lmj_base() { return lmc_accueil() . 'articles/'; }
/* Adresse publique de l'article, vide s'il n'est pas dans le journal. */
function lmj_adresse( $p ) {
	return lmj_a_la_main( $p ) ? lmc_accueil() . rawurlencode( lmj_a_la_main( $p ) ) : ( lmj_en_ligne( $p ) ? lmj_base() . '?n=' . $p->ID : '' );
}
function lmj_signature( $p ) {
	$s = get_post_meta( $p->ID, LMJ_SIGNATURE, true );
	if ( ! $s ) {
		$s = get_user_meta( $p->post_author, LMJ_SIGNATURE . '_' . lmj_langue( $p ), true );
	}
	return $s ? $s : lma_nom( $p->post_author );
}
/* « S3 » dans les renseignements du compte : deuxième année. Rien pour un professeur ni pour un compte sans classe. */
function lmj_annee( $uid, $l ) {
	if ( user_can( $uid, 'edit_others_posts' ) || ! preg_match( '/\bS([1-6])\b/', (string) get_user_meta( $uid, 'description', true ), $m ) ) {
		return '';
	}
	$n  = (int) ceil( $m[1] / 2 );
	$ar = array( 1 => 'السنة الأولى', 'السنة الثانية', 'السنة الثالثة' );
	return 'fr' === $l ? ( 1 === $n ? '1re' : $n . 'e' ) . ' année' : $ar[ $n ];
}
function lmj_articles( $nombre ) {
	return get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'meta_key' => LMJ_DATE, 'orderby' => array( 'meta_value' => 'DESC', 'ID' => 'DESC' ), 'numberposts' => $nombre, 'lang' => '' ) );
}

/* ---------- Décisions du professeur ---------- */
function lmj_publier( $p ) {
	if ( ! lmj_peut_publier( $p ) || lmj_a_la_main( $p ) || lmj_en_ligne( $p ) || ! in_array( $p->post_status, array( 'pending', 'a-traduire', 'publish' ), true ) ) {
		return new WP_Error( 'e_statut' );
	}
	$s = lmc_champ( 'signature' );
	if ( ! $s ) {
		return new WP_Error( 'e_signature' );
	}
	if ( 'publish' !== $p->post_status ) {
		$r = wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
	}
	update_post_meta( $p->ID, LMJ_SIGNATURE, wp_slash( $s ) );
	update_user_meta( $p->post_author, LMJ_SIGNATURE . '_' . lmj_langue( $p ), wp_slash( $s ) );
	update_post_meta( $p->ID, LMJ_DATE, current_time( 'mysql' ) );
	return 'ok_publie';
}
function lmj_retirer( $p ) {
	if ( ! lmj_peut_publier( $p ) || ! lmj_en_ligne( $p ) ) {
		return new WP_Error( 'e_statut' );
	}
	delete_post_meta( $p->ID, LMJ_DATE );
	return 'ok_retire';
}

/* ---------- Page publique ---------- */
/* Début du texte, sans mise en forme. */
function lmj_extrait( $texte ) {
	return wp_html_excerpt( trim( preg_replace( '~\s+~u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $texte ) ), ENT_QUOTES, 'UTF-8' ) ) ), 180, '…' );
}
/* Appelée par /articles/index.php, avec ou sans compte : ne montre que les articles du journal. */
function lmj_entree() {
	$l = lmc_langue();
	/* Seulement pour les unes gardées en mémoire par un navigateur : les nouvelles demandent « une ». */
	if ( isset( $_GET['cartes'] ) ) {
		$l = 'fr' === $_GET['cartes'] ? 'fr' : 'ar';
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=60' );
		header( 'X-Robots-Tag: noindex' );
		$tous = lmj_articles( LMJ_UNE + 1 );
		echo '<!--lmedia-->' . implode( '', array_map( function ( $p ) use ( $l ) { return lmj_carte( $p, $l ); }, array_slice( $tous, 0, LMJ_UNE ) ) );
		if ( count( $tous ) > LMJ_UNE ) {
			echo lmj_lien_tous( $l );
		}
		exit;
	}
	if ( isset( $_GET['une'] ) ) {
		lmj_une( 'fr' === $_GET['une'] ? 'fr' : 'ar' );
		exit;
	}
	if ( isset( $_GET['n'] ) ) {
		$p = is_string( $_GET['n'] ) ? get_post( absint( $_GET['n'] ) ) : null;
		lmj_en_ligne( $p ) ? lmj_page_article( $p ) : lmj_page_absente( $l );
		exit;
	}
	lmj_page_liste( $l );
	exit;
}

function lmj_modele( $l, $tete, $corps, $autre ) {
	$jours = 'fr' === $l ? array( 'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi' ) : array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' );
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo strtr( file_get_contents( dirname( untrailingslashit( ABSPATH ) ) . "/articles/modele-$l.html" ), array(
		'{{TETE}}'  => $tete . lmj_style(),
		'{{DATE}}'  => $jours[ (int) current_time( 'w' ) ] . ' ' . lmc_date( current_time( 'Y-m-d' ), $l ),
		'{{AUTRE}}' => esc_url( $autre ),
		'{{CORPS}}' => $corps,
	) );
}
function lmj_style() {
	return '<style>
.lmj{max-width:860px;margin:0 auto;padding:28px 24px 56px}.lmj article{display:grid;gap:20px;grid-template-columns:minmax(0,1fr)}
.lmj .fil{font-size:15px;color:#4A5468}.lmj .genre{display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:15px;color:#4A5468}.lmj .genre b{background:#0B3A8F;color:#fff;font-size:13px;padding:4px 10px;border-radius:3px}
.lmj h1{margin:0;font-size:clamp(24px,3.6vw,32px);line-height:1.5;font-weight:800;overflow-wrap:anywhere}
.lmj .qui{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;padding:14px 0;border-block:1px solid #DDE3EE;font-size:16px;line-height:1.7}.lmj .qui span{color:#4A5468}
.lmj .partage{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.lmj .partage>span{font-size:13px;font-weight:700;color:#4A5468}
.lmj .partage a,.lmj .partage button{width:44px;height:44px;border:1px solid #C9D2E3;border-radius:22px;background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;padding:0}
.lmj figure{margin:0;display:grid;gap:8px}.lmj figure img{width:100%;height:auto;border-radius:4px;display:block}.lmj figcaption{font-size:15px;line-height:1.7;color:#4A5468}
.lmj .corps{font-size:20px;line-height:2;overflow-wrap:anywhere}.lmj .corps>*{margin:0 0 18px}.lmj .corps h2,.lmj .corps h3{font-size:21px;line-height:1.5;color:#0B3A8F;margin-top:26px}.lmj .corps li{margin-bottom:6px}
.lmj .corps blockquote{border-inline-start:4px solid #F2A900;padding-inline-start:18px;color:#3A4660}.lmj .corps blockquote p{margin:0 0 8px}.lmj .corps a{text-decoration:underline}
.lmj .film{aspect-ratio:16/9;width:100%;border:0;border-radius:4px;background:#141B2D}.lmj .film.debout{aspect-ratio:9/16;max-width:360px;margin-inline:auto;display:block}
html[lang=ar] .lmj h1,html[lang=ar] .lmj h2,html[lang=ar] .lmj .genre b{font-family:"Noto Kufi Arabic",Tahoma,sans-serif}
html[lang=fr] .lmj h1{font-family:"Source Serif 4",Georgia,serif;line-height:1.2}html[lang=fr] .lmj .corps{font-family:"Source Serif 4",Georgia,serif;font-size:19px;line-height:1.75}
</style>';
}
/* Ce que montrent les moteurs de recherche et les liens partagés sur WhatsApp ou Facebook. */
function lmj_tete( $l, $titre, $resume, $url, $image = array() ) {
	$m = array( 'og:type' => $image || $resume ? 'article' : 'website', 'og:site_name' => 'LMEDIA', 'og:locale' => 'fr' === $l ? 'fr_FR' : 'ar_AR', 'og:url' => $url, 'og:title' => $titre, 'og:description' => $resume );
	if ( $image ) {
		$m += array( 'og:image' => $image[0], 'og:image:width' => $image[1], 'og:image:height' => $image[2] );
	}
	$h = '<title>' . esc_html( $titre ) . ' · LMEDIA</title><link rel="canonical" href="' . esc_url( $url ) . '"><meta name="description" content="' . esc_attr( $resume ) . '"><meta name="twitter:card" content="summary_large_image">';
	foreach ( array_filter( $m ) as $k => $v ) {
		$h .= '<meta property="' . $k . '" content="' . esc_attr( $v ) . '">';
	}
	return $h;
}
function lmj_partage( $url, $titre, $l ) {
	$u = rawurlencode( $url );
	$t = rawurlencode( $titre );
	$r = '<div class="partage"><span>' . esc_html( lmj_t( 'partager', $l ) ) . '</span>';
	foreach ( array(
		'Facebook' => array( "https://www.facebook.com/sharer/sharer.php?u=$u", 'M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.6 1.6-1.6h1.7V4.4c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2v2.3H7.4V14h2.8v8z' ),
		'WhatsApp' => array( "https://wa.me/?text=$t%20$u", 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.1 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z' ),
		'X'        => array( "https://twitter.com/intent/tweet?url=$u&text=$t", 'M17.8 3h3l-6.6 7.6L22 21h-6.1l-4.8-6.2L5.6 21h-3l7.1-8.1L2.2 3h6.2l4.3 5.7zm-1 16.2h1.7L7.3 4.7H5.5z' ),
		'LinkedIn' => array( "https://www.linkedin.com/sharing/share-offsite/?url=$u", 'M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V21h-4z' ),
	) as $nom => $x ) {
		$r .= '<a href="' . esc_url( $x[0] ) . '" target="_blank" rel="noopener" aria-label="' . $nom . '" title="' . $nom . '"><svg width="18" height="18" viewBox="0 0 24 24" fill="#0B3A8F" aria-hidden="true"><path d="' . $x[1] . '"/></svg></a>';
	}
	$c = esc_attr( lmj_t( 'copier', $l ) );
	return $r . '<button type="button" aria-label="' . $c . '" title="' . $c . '" data-u="' . esc_attr( $url ) . '" data-ok="' . esc_attr( lmj_t( 'copie', $l ) ) . '" onclick="var b=this;navigator.clipboard&&navigator.clipboard.writeText(b.dataset.u).then(function(){b.title=b.dataset.ok;b.setAttribute(\'aria-label\',b.dataset.ok);b.style.background=\'#FFF6DD\'})"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0B3A8F" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg></button></div>';
}
function lmj_figure( $id, $legende, $premiere = false ) {
	$img = wp_get_attachment_image( $id, 'large', false, array( 'alt' => $legende, 'loading' => $premiere ? 'eager' : 'lazy' ) );
	return $img ? '<figure>' . $img . ( $legende ? '<figcaption>' . esc_html( $legende ) . '</figcaption>' : '' ) . '</figure>' : '';
}
function lmj_video( $url, $l ) {
	if ( preg_match( '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})(?![\w-])~i', $url, $m ) ) {
		return '<iframe class="film' . ( lmj_verticale( $url ) ? ' debout' : '' ) . '" src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="' . esc_attr( lmj_t( 'video', $l ) ) . '" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
	}
	return '<p><a target="_blank" rel="noopener noreferrer" href="' . esc_url( $url ) . '">' . esc_html( lmj_t( 'video', $l ) ) . '</a></p>';
}
function lmj_rubrique( $v ) {
	$r = $v['rubrique'] ? get_term( $v['rubrique'] ) : null;
	return $r && ! is_wp_error( $r ) ? html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' ) : '';
}
function lmj_page_article( $p ) {
	$v     = lma_lire( $p );
	$l     = $v['langue'];
	$url   = lmj_adresse( $p );
	$jour  = lmc_date( substr( get_post_meta( $p->ID, LMJ_DATE, true ), 0, 10 ), $l );
	$rub   = lmj_rubrique( $v );
	$annee = lmj_annee( $p->post_author, $l );
	$une   = (int) get_post_thumbnail_id( $p );
	/* Un article écrit dans l'éditeur complet garde sa mise en forme ; une vidéo y est une simple adresse, remplacée ici par le lecteur. */
	$texte = $v['simple'] ? $v['texte'] : do_blocks( preg_replace( '~<!-- wp:embed .*?<!-- /wp:embed -->~s', '', $p->post_content ) );
	$corps = wp_kses_post( $texte );
	if ( $v['simple'] ) {
		foreach ( $v['photos'] as $i => $x ) {
			$corps .= $une && 0 === $i ? '' : lmj_figure( $x['id'], $x['legende'] );
		}
	}
	$corps .= $v['video'] ? lmj_video( $v['video'], $l ) : '';
	$titre  = '' === $p->post_title ? lma_t( 'sans_titre', $l ) : $p->post_title;
	$ph     = $une ? $une : ( $v['photos'] ? $v['photos'][0]['id'] : 0 );
	$image  = $ph ? wp_get_attachment_image_src( $ph, 'large' ) : array();
	$resume = lmj_extrait( $texte );
	/* L'autre langue : la traduction si elle est aussi dans le journal, sinon l'accueil. */
	$o     = 'fr' === $l ? 'ar' : 'fr';
	$tr    = function_exists( 'pll_get_post' ) ? get_post( (int) pll_get_post( $p->ID, $o ) ) : null;
	$autre = $tr && $tr->ID !== $p->ID && lmj_adresse( $tr ) ? lmj_adresse( $tr ) : lmc_accueil() . ( 'ar' === $o ? 'ar.html' : 'index.html' );
	$h     = '<main class="lmj"><article><nav class="fil"><a href="' . esc_url( lmc_accueil() . ( 'ar' === $l ? 'ar.html' : 'index.html' ) ) . '">' . esc_html( lmj_t( 'accueil', $l ) ) . '</a> ' . ( 'ar' === $l ? '‹' : '›' ) . ' <a href="' . esc_url( lmj_base() . ( 'fr' === $l ? '?l=fr' : '' ) ) . '">' . esc_html( lmj_t( 'tous', $l ) ) . '</a></nav>';
	$genre = ( $rub ? '<b>' . esc_html( $rub ) . '</b>' : '' ) . ( $annee ? '<span>' . esc_html( lmj_t( 'etudiant', $l ) . ' · ' . $annee ) . '</span>' : '' );
	$h    .= $genre ? '<div class="genre">' . $genre . '</div>' : '';
	$h    .= '<h1>' . esc_html( $titre ) . '</h1><div class="qui"><div>' . esc_html( lmj_t( 'par', $l ) ) . '<strong><bdi>' . esc_html( lmj_signature( $p ) ) . '</bdi></strong><br><span>' . esc_html( lmj_t( 'publie', $l ) . ' ' . $jour ) . '</span></div>' . lmj_partage( $url, $titre, $l ) . '</div>';
	$h    .= $une ? lmj_figure( $une, (string) wp_get_attachment_caption( $une ), true ) : '';
	$h    .= '<div class="corps">' . $corps . '</div>' . lmj_partage( $url, $titre, $l ) . '</article></main>';
	header( 'Cache-Control: public, max-age=60' );
	lmj_modele( $l, lmj_tete( $l, $titre, $resume, $url, $image ? $image : array() ), $h, $autre );
}
/* Rubrique de l'article, dans la langue de la page. */
function lmj_rubrique_dans( $p, $l ) {
	$rub = lma_lire( $p )['rubrique'];
	$tr  = $rub && function_exists( 'pll_get_term' ) ? pll_get_term( $rub, $l ) : 0;
	return $tr ? $tr : $rub;
}
function lmj_lien_tous( $l ) {
	return '<a href="' . esc_url( lmj_base() . ( 'fr' === $l ? '?l=fr' : '' ) ) . '" style="display: block; padding: 12px 0; border-bottom: 1px solid #DDE3EE; font-size: 15px; font-weight: 700;">' . esc_html( lmj_t( 'tous', $l ) ) . '</a>';
}
/* Les cinq parties de la une : petites cartes de la colonne, grandes vignettes, vidéos, MoJo, puis grand lecteur (la dernière vidéo YouTube horizontale). Un article n'est montré qu'une fois ; s'il a une vidéo, il va d'abord sous « Vidéos », ou dans la rangée MoJo si son lien est celui d'un « Short » YouTube, donc d'une vidéo verticale. */
function lmj_une( $l ) {
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Cache-Control: public, max-age=60' );
	header( 'X-Robots-Tag: noindex' );
	$tous  = lmj_articles( 40 );
	$films = $mojo = array();
	foreach ( LMJ_VIDEOS ? $tous : array() as $p ) {
		$video = lma_lire( $p )['video'];
		if ( lmj_verticale( $video ) ) {
			$mojo[] = $p;
		} elseif ( $video ) {
			$films[] = $p;
		}
	}
	$grand = null;
	foreach ( $films as $i => $p ) {
		if ( lmj_integre( lma_lire( $p )['video'] ) ) {
			$grand = $p;
			unset( $films[ $i ] );
			break;
		}
	}
	$films = array_slice( $films, 0, LMJ_VIGNETTES );
	$mojo  = array_slice( $mojo, 0, LMJ_MOJO );
	$pris  = wp_list_pluck( array_merge( $films, $mojo, array_filter( array( $grand ) ) ), 'ID' );
	$blocs = lmj_choisir( array_filter( $tous, function ( $p ) use ( $pris ) { return ! in_array( $p->ID, $pris, true ); } ) );
	$h     = '';
	foreach ( $blocs as $b ) {
		$h   .= lmj_vignette( $b, $l );
		$pris = array_merge( $pris, wp_list_pluck( $b, 'ID' ) );
	}
	$reste = array_values( array_filter( $tous, function ( $p ) use ( $pris ) { return ! in_array( $p->ID, $pris, true ); } ) );
	echo '<!--lmedia-->' . implode( '', array_map( function ( $p ) use ( $l ) { return lmj_carte( $p, $l ); }, array_slice( $reste, 0, LMJ_UNE ) ) );
	echo ( $tous ? lmj_lien_tous( $l ) : '' ) . '<!--vignettes-->' . $h . '<!--videos-->' . implode( '', array_map( function ( $p ) use ( $l ) { return lmj_vignette_video( $p, $l ); }, $films ) ) . '<!--mojo-->' . implode( '', array_map( function ( $p ) use ( $l ) { return lmj_vignette_video( $p, $l ); }, $mojo ) ) . '<!--lecteur-->' . ( $grand ? lmj_lecteur( $grand, $l ) : '' );
}
function lmj_verticale( $video ) { return (bool) preg_match( '~^https?://(?:www\.|m\.)?youtube\.com/shorts/~i', $video ); }
/* Une vignette par rubrique, en partant de l'article le plus récent qui a une photo ; dessous, l'article suivant de la même rubrique.
   S'il y a moins de trois rubriques, les articles les plus récents complètent. */
function lmj_choisir( $tous ) {
	$blocs  = array();
	$autres = array();
	foreach ( $tous as $p ) {
		if ( ! has_post_thumbnail( $p ) ) {
			continue;
		}
		$rub = lmj_rubrique_dans( $p, 'ar' );
		$cle = $rub ? 'r' . $rub : 'p' . $p->ID;
		if ( ! isset( $blocs[ $cle ] ) && count( $blocs ) < LMJ_VIGNETTES ) {
			$blocs[ $cle ] = array( $p );
		} else {
			$autres[] = array( $cle, $p );
		}
	}
	foreach ( $autres as $x ) {
		if ( count( $blocs ) < LMJ_VIGNETTES ) {
			$blocs[ 'p' . $x[1]->ID ] = array( $x[1] );
		} elseif ( isset( $blocs[ $x[0] ] ) && 1 === count( $blocs[ $x[0] ] ) ) {
			$blocs[ $x[0] ][] = $x[1];
		}
	}
	return array_values( $blocs );
}
function lmj_titre( $p, $l, $style ) {
	$la = lmj_langue( $p );
	return '<a href="' . esc_url( lmj_adresse( $p ) ) . '" lang="' . $la . '" dir="' . ( 'ar' === $la ? 'rtl' : 'ltr' ) . '" style="' . $style . '; text-align: ' . ( 'fr' === $l ? 'left' : 'right' ) . '; overflow-wrap: anywhere;">' . esc_html( '' === $p->post_title ? lma_t( 'sans_titre', $l ) : $p->post_title ) . '</a>';
}
/* Grande vignette : même présentation que les blocs « Rubriques » écrits dans la une. */
function lmj_vignette( $bloc, $l ) {
	$p     = $bloc[0];
	$fr    = 'fr' === $l;
	$la    = lmj_langue( $p );
	$annee = lmj_annee( $p->post_author, $l );
	$rub   = lmj_rubrique( array( 'rubrique' => lmj_rubrique_dans( $p, $l ) ) );
	$genre = implode( ' · ', array_filter( array( $rub ? $rub : lmj_t( 'etudiant', $l ), $la !== $l ? lmj_t( 'en_' . $la, $l ) : '' ) ) );
	$police = 'ar' === $la ? 'line-height: 1.5' : "font-family: 'Source Serif 4', Georgia, serif; line-height: 1.25";
	return '<div style="display: flex; flex-direction: column; gap: 12px; min-width: 0;"><h2 style="margin: 0; font-size: ' . ( $fr ? '14px; letter-spacing: 0.08em; text-transform: uppercase' : '17px' ) . '; color: #0B3A8F; border-top: 3px solid #0B3A8F; padding-top: 10px;">' . esc_html( $genre ) . '</h2>'
		. '<a href="' . esc_url( lmj_adresse( $p ) ) . '" tabindex="-1" aria-hidden="true" style="display: block;"><img src="' . esc_url( get_the_post_thumbnail_url( $p, 'large' ) ) . '" alt="" loading="lazy" style="display: block; width: 100%; aspect-ratio: 3 / 2; object-fit: cover; object-position: center 30%; background: #DCE3F0; border-radius: 4px;"></a>'
		. lmj_titre( $p, $l, $police . '; font-size: 22px; font-weight: 700; color: #141B2D' )
		. '<span style="font-size: ' . ( $fr ? '13px' : '15px' ) . '; color: #4A5468;">' . esc_html( lmj_t( 'par', $l ) ) . '<bdi>' . esc_html( lmj_signature( $p ) ) . '</bdi>' . ( $annee ? ( $fr ? ', ' : '، ' ) . esc_html( $annee ) : '' ) . '</span>'
		. ( isset( $bloc[1] ) ? lmj_titre( $bloc[1], $l, 'font-size: ' . ( $fr ? '16px' : '17px' ) . '; line-height: 1.5; color: #3A4660; border-top: 1px solid #DDE3EE; padding-top: 10px' ) : '' ) . '</div>';
}
/* Numéro de la vidéo YouTube, vide pour un autre site. */
function lmj_integre( $video ) { return preg_match( '~youtube-nocookie\.com/embed/([\w-]{11})"~', lmj_video( $video, 'fr' ), $m ) ? $m[1] : ''; }
/* Grand lecteur de la section « Vidéos », avec le titre, le début du texte et le lien de l'article. */
function lmj_lecteur( $p, $l ) {
	$v     = lma_lire( $p );
	$fr    = 'fr' === $l;
	$la    = lmj_langue( $p );
	$annee = lmj_annee( $p->post_author, $l );
	$rub   = lmj_rubrique( array( 'rubrique' => lmj_rubrique_dans( $p, $l ) ) );
	$texte = lmj_extrait( $v['simple'] ? $v['texte'] : preg_replace( '~<!-- wp:embed .*?<!-- /wp:embed -->~s', '', $p->post_content ) );
	$sens  = 'lang="' . $la . '" dir="' . ( 'ar' === $la ? 'rtl' : 'ltr' ) . '" style="text-align: ' . ( $fr ? 'left' : 'right' ) . '; overflow-wrap: anywhere; ';
	return '<div style="flex: 999 1 560px; min-width: 0;"><div style="aspect-ratio: 16 / 9; width: 100%; border-radius: 4px; overflow: hidden; background: #141B2D;"><iframe src="https://www.youtube-nocookie.com/embed/' . lmj_integre( $v['video'] ) . '?enablejsapi=1&amp;mute=1&amp;playsinline=1" title="' . esc_attr( $p->post_title ) . '" style="width: 100%; height: 100%; border: 0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe></div></div>'
		. '<div style="flex: 1 1 300px; min-width: 0; align-self: flex-start; display: flex; flex-direction: column; gap: 12px; border-top: 3px solid #F2A900; padding-top: 12px; color: #141B2D;">'
		. '<span style="font-size: ' . ( $fr ? '12px; letter-spacing: 0.06em; text-transform: uppercase' : '14px' ) . '; font-weight: 700; color: #0B3A8F;">' . esc_html( lmj_t( 'derniere', $l ) . ( $rub ? ' · ' . $rub : '' ) ) . '</span>'
		. '<span ' . $sens . ( 'fr' === $la ? "font-family: 'Source Serif 4', Georgia, serif; line-height: 1.25; " : 'line-height: 1.5; ' ) . 'font-size: 26px; font-weight: 700;">' . esc_html( '' === $p->post_title ? lma_t( 'sans_titre', $l ) : $p->post_title ) . '</span>'
		. ( $texte ? '<span ' . $sens . 'font-size: 16px; line-height: 1.7; color: #3A4660;">' . esc_html( $texte ) . '</span>' : '' )
		. '<span style="font-size: ' . ( $fr ? '13px' : '15px' ) . '; color: #4A5468;">' . esc_html( lmj_t( 'par', $l ) ) . '<bdi>' . esc_html( lmj_signature( $p ) ) . '</bdi>' . ( $annee ? ( $fr ? ', ' : '، ' ) . esc_html( $annee ) : '' ) . '</span>'
		. '<a href="' . esc_url( lmj_adresse( $p ) ) . '" style="font-weight: 700; font-size: 16px;">' . esc_html( lmj_t( 'lire', $l ) ) . '</a>'
		. '<a href="https://www.youtube.com/@LE7TV" target="_blank" rel="noopener" style="font-size: 13px;">' . esc_html( lmj_t( 'le7tv', $l ) ) . '</a></div>';
}
/* Image d'une vidéo, dans un cadre de même format pour toute la rangée. Vidéo horizontale : une image verticale y paraît entière, au centre, sur un fond flou tiré d'elle-même. */
function lmj_image_video( $p, $video, $v ) {
	$style = 'position: absolute; inset: 0; display: block; width: 100%; height: 100%; object-position: center 30%; object-fit: ';
	$x     = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $p ), 'large' );
	if ( $x ) {
		$img = '<img src="' . esc_url( $x[0] ) . '" alt="" loading="lazy" style="' . $style;
		return ! $v && $x[2] > $x[1] ? $img . 'cover; filter: blur(18px) brightness(.7); transform: scale(1.15);">' . $img . 'contain;">' : $img . 'cover;">';
	}
	$id = lmj_integre( $video );
	if ( $id ) {
		/* YouTube répond par une petite image grise (120 px) quand la grande n'existe pas. */
		$u = 'https://i.ytimg.com/vi/' . $id . '/';
		return '<img src="' . $u . ( $v ? 'oar2' : 'maxresdefault' ) . '.jpg" alt="" loading="lazy" onload="if(this.naturalWidth<200){this.onload=null;this.src=\'' . $u . ( $v ? 'hqdefault' : 'mqdefault' ) . '.jpg\'}" style="' . $style . 'cover;">';
	}
	return '';
}
/* Vignette d'un article qui a une vidéo : cadre vertical dans la rangée MoJo, horizontal sous « Vidéos ». */
function lmj_vignette_video( $p, $l ) {
	$video = lma_lire( $p )['video'];
	$v     = lmj_verticale( $video );
	$fr    = 'fr' === $l;
	$la    = lmj_langue( $p );
	$rub   = lmj_rubrique( array( 'rubrique' => lmj_rubrique_dans( $p, $l ) ) );
	$annee = lmj_annee( $p->post_author, $l );
	$genre = implode( ' · ', array_filter( array( $rub ? $rub : lmj_t( 'etudiant', $l ), $la !== $l ? lmj_t( 'en_' . $la, $l ) : '' ) ) );
	return '<a href="' . esc_url( lmj_adresse( $p ) ) . '" style="display: flex; flex-direction: column; gap: 8px; min-width: 0; color: #141B2D; text-decoration: none;"><span style="position: relative; display: block; aspect-ratio: ' . ( $v ? '9 / 16' : '16 / 9' ) . '; background: #0B3A8F; border-radius: 4px; overflow: hidden;">' . lmj_image_video( $p, $video, $v )
		. '<svg width="54" height="54" viewBox="0 0 54 54" aria-hidden="true" style="position: absolute; inset: 0; margin: auto;"><circle cx="27" cy="27" r="27" fill="#0B3A8F" fill-opacity=".85"/><path d="M21 16l18 11-18 11z" fill="#fff"/></svg>'
		. '<span style="position: absolute; bottom: 8px; inset-inline-start: 8px; background: #0B3A8F; color: #FFFFFF; font-size: ' . ( $fr ? '11px; text-transform: uppercase' : '12px' ) . '; font-weight: 700; padding: 3px 6px; border-radius: 3px;">' . esc_html( $genre ) . '</span></span>'
		. '<span lang="' . $la . '" dir="' . ( 'ar' === $la ? 'rtl' : 'ltr' ) . '" style="font-size: ' . ( 'ar' === $la ? '17px; line-height: 1.5' : '16px; line-height: 1.3' ) . '; font-weight: 700; text-align: ' . ( $fr ? 'left' : 'right' ) . '; overflow-wrap: anywhere;">' . esc_html( '' === $p->post_title ? lma_t( 'sans_titre', $l ) : $p->post_title ) . '</span>'
		. '<span style="font-size: ' . ( $fr ? '13px' : '15px' ) . '; color: #4A5468;">' . esc_html( lmj_t( 'par', $l ) ) . '<bdi>' . esc_html( lmj_signature( $p ) ) . '</bdi>' . ( $annee ? ( $fr ? ', ' : '، ' ) . esc_html( $annee ) : '' ) . '</span></a>';
}
/* Carte d'un article, comme celles de la une. */
function lmj_carte( $p, $l ) {
	$la    = lmj_langue( $p );
	$annee = lmj_annee( $p->post_author, $l );
	$rub   = lmj_rubrique_dans( $p, $l );
	$genre = implode( ' · ', array_filter( array( lmj_rubrique( array( 'rubrique' => $rub ) ), $annee ? lmj_t( 'etudiant', $l ) : '', $la !== $l ? lmj_t( 'en_' . $la, $l ) : '' ) ) );
	$img   = get_the_post_thumbnail_url( $p, 'medium' );
	$fr    = 'fr' === $l;
	return '<a class="lm-home-st" href="' . esc_url( lmj_adresse( $p ) ) . '" style="display: flex; gap: 14px; align-items: center; padding: 12px 0; border-bottom: 1px solid #DDE3EE; color: #141B2D; text-decoration: none;">'
		. ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" style="flex: 0 0 96px; width: 96px; height: 72px; object-fit: cover; object-position: center 30%; border-radius: 4px; display: block;">' : '' )
		. '<span style="display: flex; flex-direction: column; gap: 3px; min-width: 0;"><span style="font-size: ' . ( $fr ? '12px; letter-spacing: 0.06em; text-transform: uppercase' : '13px' ) . '; color: #0B3A8F; font-weight: 700;">' . esc_html( $genre ) . '</span>'
		. '<span lang="' . $la . '" dir="' . ( 'ar' === $la ? 'rtl' : 'ltr' ) . '" style="' . ( 'fr' === $la ? "font-family: 'Source Serif 4', Georgia, serif; line-height: 1.25; " : 'line-height: 1.5; ' ) . 'text-align: ' . ( $fr ? 'left' : 'right' ) . '; font-size: 18px; font-weight: 700; overflow-wrap: anywhere;">' . esc_html( '' === $p->post_title ? lma_t( 'sans_titre', $l ) : $p->post_title ) . '</span>'
		. '<span style="font-size: 13px; color: #4A5468;">' . esc_html( lmj_t( 'par', $l ) ) . '<bdi>' . esc_html( lmj_signature( $p ) ) . '</bdi>' . ( $annee ? ( $fr ? ', ' : '، ' ) . esc_html( $annee ) : '' ) . '</span></span></a>';
}
function lmj_page_liste( $l ) {
	$tous = lmj_articles( 200 );
	$h    = '<main class="lmj"><h1>' . esc_html( lmj_t( 'tous', $l ) ) . '</h1>' . ( $tous ? implode( '', array_map( function ( $p ) use ( $l ) { return lmj_carte( $p, $l ); }, $tous ) ) : '<p>' . esc_html( lmj_t( 'aucun', $l ) ) . '</p>' ) . '</main>';
	header( 'Cache-Control: public, max-age=60' );
	lmj_modele( $l, lmj_tete( $l, lmj_t( 'tous', $l ), '', lmj_base() . ( 'fr' === $l ? '?l=fr' : '' ) ), $h, lmj_base() . ( 'fr' === $l ? '' : '?l=fr' ) );
}
function lmj_page_absente( $l ) {
	status_header( 404 );
	nocache_headers();
	$h = '<main class="lmj"><h1>' . esc_html( lmj_t( 'absent', 'ar' ) ) . '</h1><p>' . esc_html( lmj_t( 'absent_t', 'ar' ) ) . '</p><div lang="fr" dir="ltr"><h1>' . esc_html( lmj_t( 'absent', 'fr' ) ) . '</h1><p>' . esc_html( lmj_t( 'absent_t', 'fr' ) ) . '</p></div></main>';
	lmj_modele( $l, '<title>LMEDIA</title><meta name="robots" content="noindex">', $h, lmc_accueil() . ( 'fr' === $l ? 'ar.html' : 'index.html' ) );
}

/* ---------- Dans la page de relecture ---------- */
/* Champ « signature », avec le nom déjà utilisé pour cet auteur. */
function lmj_champ_signature( $p, $t, $erreur ) {
	return '<label>' . $t( 'signature' ) . '<input name="signature" dir="auto" maxlength="120" value="' . esc_attr( $erreur && isset( $_POST['signature'] ) ? lmc_champ( 'signature' ) : lmj_signature( $p ) ) . '"><small>' . $t( 'ar' === lmj_langue( $p ) ? 'signature_ar' : 'signature_fr' ) . '</small></label>';
}
/* Article accepté : le voir dans le journal, l'y publier ou l'en retirer. */
function lmj_encadre( $p, $t, $action, $erreur ) {
	$debut = '<form method="post" action="' . $action . '">' . wp_nonce_field( 'lma', '_wpnonce', false, false ) . '<input type="hidden" name="lu" value="' . esc_attr( $p->post_modified_gmt ) . '">';
	$url   = lmj_adresse( $p );
	if ( $url ) {
		echo '<a class="btn plein" target="_blank" href="' . esc_url( $url ) . '">' . $t( 'j_voir' ) . '</a>';
	}
	if ( ! lmj_peut_publier( $p ) || lmj_a_la_main( $p ) ) {
		return;
	}
	if ( $url ) {
		echo '<details class="retouche"><summary>' . $t( 'j_retirer' ) . '</summary>' . $debut . '<small>' . $t( 'j_retirer_t' ) . '</small><button class="btn" name="decision" value="retirer">' . $t( 'j_retirer_oui' ) . '</button></form></details>';
	} elseif ( in_array( $p->post_status, array( 'publish', 'a-traduire' ), true ) ) {
		echo str_replace( '<form ', '<form class="fiche" ', $debut ) . '<h2>' . $t( 'j_absent' ) . '</h2>' . lmj_champ_signature( $p, $t, $erreur ) . '<button class="btn or" name="decision" value="publier">' . $t( 'j_publier' ) . '</button><small>' . $t( 'j_note' ) . '</small></form>';
	}
}
