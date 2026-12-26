<?php
/**
 * Plugin Name: LMEDIA, compteurs
 * Description: Visiteurs du journal, lectures des articles et téléchargements des cours. Les chiffres sont publics ; les noms ne sont visibles que par le professeur du cours et l'administrateur.
 * Version: 1.1
 *
 * À placer dans redaction/wp-content/mu-plugins/, avec lmedia-compteurs.js. Dépend de lmedia-cours.php (0.8) ; utilise lmedia-journal.php s'il est présent.
 * Mise en place : wp eval "lmk_installer();" ajoute le script aux pages du journal (à relancer après l'ajout ou le remplacement d'une page). wp eval "lmk_retirer();" l'enlève.
 *
 * Aucune adresse Internet ni identifiant de visiteur n'est gardé : un cookie dit seulement « déjà venu aujourd'hui » (lmk_j).
 * Visiteurs = somme des visiteurs de chaque jour : un appareil compte une fois par jour (3 aujourd'hui et 2 demain font 5).
 */

defined( 'ABSPATH' ) || exit;

const LMK_BASE   = '1';
/* Premier jour de lancement (Rachid) : le total public des visiteurs part de ce jour. Avant, il n'est pas affiché. La même date est écrite dans les libellés. */
defined( 'LMK_LANCEMENT' ) || define( 'LMK_LANCEMENT', '2026-12-28' );
const LMK_SCRIPT = '<script src="/redaction/wp-content/mu-plugins/lmedia-compteurs.js" defer></script>';
const LMK_HORS   = array( 'index.html', 'ar.html', 'article.html' ); // les unes et la page de démonstration ne sont pas des articles
const LMK_PAUSE  = 600;  // un même document repris dans les 10 minutes ne compte qu'une fois
const LMK_LIMITE = 300;  // comptages par heure et par connexion Internet (toute une école peut partager la même)

function lmk_t( $cle, $l ) {
	static $t = array(
		'onglet'     => array( 'الأرقام', 'Chiffres' ),
		'telecharge' => array( 'التنزيلات:', 'Téléchargements :' ),
		'avis'       => array( 'عند تنزيل درس، يظهر اسمك لأستاذ المادة. أما الزوار فيرون العدد فقط.', 'Quand vous téléchargez un cours, son professeur voit votre nom. Le public ne voit que le nombre.' ),
		'site'       => array( 'زوار الجريدة', 'Visiteurs du journal' ),
		'visiteurs'  => array( 'المجموع ابتداءً من 28 دجنبر 2026', 'au total, à partir du 28 décembre 2026' ),
		'jour'       => array( 'اليوم', 'aujourd’hui' ),
		'semaine'    => array( 'آخر 7 أيام', 'sur 7 jours' ),
		'lus'        => array( 'الأكثر قراءة في آخر 7 أيام', 'Les plus lus sur 7 jours' ),
		'lectures'   => array( 'القراءات:', 'Lectures :' ),
		'mes'        => array( 'من نزّل دروسي؟', 'Qui a téléchargé mes cours ?' ),
		'prive'      => array( 'هذه الأسماء لا يراها إلا أنت ومدير الموقع. المعاينة لا تُحتسب.', 'Vous seul et l’administrateur voyez ces noms. Les aperçus ne sont pas comptés.' ),
		'personnes'  => array( 'الطلبة:', 'Étudiants :' ),
		'personne'   => array( 'لا تنزيلات بعد.', 'Aucun téléchargement pour l’instant.' ),
		'aucun'      => array( 'لا توجد أرقام بعد.', 'Pas encore de chiffres.' ),
		'noms'       => array( 'عرض الأسماء', 'Voir les noms' ),
	);
	return $t[ $cle ][ 'fr' === $l ? 1 : 0 ];
}

/* ---------- Données : un total par jour et par clé, une ligne par étudiant et par document ---------- */
function lmk_table( $nom ) { global $wpdb; return $wpdb->prefix . 'lmk_' . $nom; }
add_action( 'init', function () {
	if ( LMK_BASE === get_option( 'lmk_base' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	global $wpdb;
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . lmk_table( 'jours' ) . " (\n jour date NOT NULL,\n cle varchar(150) NOT NULL,\n n bigint(20) unsigned NOT NULL DEFAULT 0,\n PRIMARY KEY  (jour,cle),\n KEY cle (cle)\n) $c;" );
	dbDelta( 'CREATE TABLE ' . lmk_table( 'documents' ) . " (\n lecon bigint(20) unsigned NOT NULL,\n piece varchar(20) NOT NULL,\n compte bigint(20) unsigned NOT NULL,\n fois int(10) unsigned NOT NULL DEFAULT 1,\n derniere datetime NOT NULL,\n PRIMARY KEY  (lecon,piece,compte)\n) $c;" );
	update_option( 'lmk_base', LMK_BASE );
} );
function lmk_ajouter( $cle ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . lmk_table( 'jours' ) . ' (jour,cle,n) VALUES (%s,%s,1) ON DUPLICATE KEY UPDATE n=n+1', wp_date( 'Y-m-d' ), $cle ) );
}
function lmk_total( $cle, $jours = 0 ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(n) FROM ' . lmk_table( 'jours' ) . ' WHERE cle=%s AND jour>=%s', $cle, lmk_depuis( $jours ) ) );
}
function lmk_visiteurs() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(n) FROM ' . lmk_table( 'jours' ) . ' WHERE cle=%s AND jour>=%s', 'visite', LMK_LANCEMENT ) );
}
function lmk_depuis( $jours ) { return $jours ? wp_date( 'Y-m-d', time() - ( $jours - 1 ) * DAY_IN_SECONDS ) : '2000-01-01'; }

/* ---------- Articles : pages faites à la main (racine du journal) et articles publiés (/articles/?n=) ---------- */
function lmk_racine() { return dirname( untrailingslashit( ABSPATH ) ) . '/'; }

/* La clé d'une page, vide si ce n'est pas un article. Les versions arabe et française d'un même article ont la même clé. */
function lmk_cle( $page ) {
	if ( preg_match( '/^n:(\d+)$/', $page, $m ) ) {
		$p = function_exists( 'lmj_en_ligne' ) ? get_post( (int) $m[1] ) : null;
		return $p && lmj_en_ligne( $p ) ? 'n:' . $p->ID : '';
	}
	if ( ! preg_match( '/^[a-z0-9][a-z0-9-]*\.html$/', $page ) || in_array( $page, LMK_HORS, true ) || ! is_file( lmk_racine() . $page ) ) {
		return '';
	}
	$fr = preg_replace( '/-ar\.html$/', '.html', $page );
	return 'p:' . ( is_file( lmk_racine() . $fr ) ? $fr : $page );
}
/* Titre et adresse d'un article, dans la langue demandée si elle existe. */
function lmk_article( $cle, $l ) {
	list( $sorte, $nom ) = explode( ':', $cle, 2 );
	if ( 'n' === $sorte ) {
		$p = lmk_cle( $cle ) ? get_post( (int) $nom ) : null;
		return $p ? array( 'titre' => html_entity_decode( wp_strip_all_tags( $p->post_title ), ENT_QUOTES, 'UTF-8' ), 'url' => lmj_adresse( $p ), 'langue' => lmj_langue( $p ) ) : null;
	}
	$ar = preg_replace( '/\.html$/', '-ar.html', $nom );
	$f  = 'ar' === $l && is_file( lmk_racine() . $ar ) ? $ar : $nom;
	$h  = is_file( lmk_racine() . $f ) ? (string) file_get_contents( lmk_racine() . $f ) : '';
	if ( ! preg_match( '~<h1\b[^>]*>(.*?)</h1>~su', $h, $m ) ) {
		return null;
	}
	return array( 'titre' => trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) ) ), 'url' => lmc_accueil() . $f, 'langue' => preg_match( '~<html\b[^>]*\blang="ar~i', $h ) ? 'ar' : 'fr' );
}
/* Le journal arabe ne propose que des articles en arabe ; le journal français propose tout, comme sa une. */
function lmk_plus_lus( $l, $nombre = 5 ) {
	global $wpdb;
	$r = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT cle, SUM(n) AS n FROM ' . lmk_table( 'jours' ) . " WHERE jour>=%s AND (cle LIKE 'p:%%' OR cle LIKE 'n:%%') GROUP BY cle ORDER BY n DESC, cle LIMIT 50", lmk_depuis( 7 ) ) ) as $x ) {
		$a = lmk_article( $x->cle, $l );
		if ( $a && ( 'fr' === $l || 'ar' === $a['langue'] ) ) {
			$r[] = $a + array( 'n' => (int) $x->n );
		}
		if ( count( $r ) === $nombre ) {
			break;
		}
	}
	return $r;
}

/* ---------- Téléchargements des cours ---------- */
function lmk_lien( $x, $piece ) { return add_query_arg( array( 'cours-doc' => $x['id'], 'piece' => $piece ), home_url( '/' ) ); }

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['cours-doc'] ) ) {
		return;
	}
	$id    = absint( $_GET['cours-doc'] );
	$piece = isset( $_GET['piece'] ) && 'presentation' === $_GET['piece'] ? 'presentation' : 'cours';
	lmc_exiger_compte( lmc_url( '', lmc_langue() ) );
	$p   = get_post( $id );
	$x   = $p && 'lmedia_lecon' === $p->post_type && 'publish' === $p->post_status ? get_post_meta( $id, '_lecon', true ) : null;
	$doc = is_array( $x ) && ! empty( $x[ $piece ] ) ? $x[ $piece ] : '';
	if ( ! $doc ) {
		wp_die( esc_html( lmc_t( 'e_absent', 'ar' ) . ' ' . lmc_t( 'e_absent', 'fr' ) ), '', array( 'response' => 404 ) );
	}
	if ( 'GET' === $_SERVER['REQUEST_METHOD'] && ! lmc_est_prof() ) { // les professeurs ne comptent pas
		lmk_noter( $id, $piece, get_current_user_id() );
	}
	wp_redirect( lmc_doc_url( $doc ) );
	exit;
}, -10 );

function lmk_noter( $lecon, $piece, $compte ) {
	global $wpdb;
	$t = current_time( 'mysql' );
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . lmk_table( 'documents' ) . ' (lecon,piece,compte,fois,derniere) VALUES (%d,%s,%d,1,%s) ON DUPLICATE KEY UPDATE fois=fois+IF(TIMESTAMPDIFF(SECOND,derniere,VALUES(derniere))>=%d,1,0), derniere=VALUES(derniere)', $lecon, $piece, $compte, $t, LMK_PAUSE ) );
}
/* Totaux de toutes les leçons : array( leçon => nombre ). */
function lmk_par_lecon() {
	global $wpdb;
	static $r = null;
	if ( null === $r ) {
		$r = array_map( 'intval', array_column( $wpdb->get_results( 'SELECT lecon, SUM(fois) AS n FROM ' . lmk_table( 'documents' ) . ' GROUP BY lecon', ARRAY_A ), 'n', 'lecon' ) );
	}
	return $r;
}
/* Sous les boutons d'une leçon (lmedia-cours.php). */
function lmk_nombre( $x, $l ) {
	$n = lmk_par_lecon();
	return empty( $n[ $x['id'] ] ) ? '' : '<p class="compte">' . esc_html( lmk_t( 'telecharge', $l ) ) . ' <b>' . $n[ $x['id'] ] . '</b></p>';
}
add_action( 'before_delete_post', function ( $id ) {
	global $wpdb;
	if ( 'lmedia_lecon' === get_post_type( $id ) ) {
		$wpdb->delete( lmk_table( 'documents' ), array( 'lecon' => $id ) );
	}
} );
add_action( 'deleted_user', function ( $id ) {
	global $wpdb;
	$wpdb->delete( lmk_table( 'documents' ), array( 'compte' => $id ) );
} );

/* ---------- Chiffres publics, sans aucun nom d'étudiant ---------- */
function lmk_publics( $l ) {
	$r = get_transient( "lmk_publics_$l" );
	if ( is_array( $r ) ) {
		return $r;
	}
	$cours = array();
	$total = 0;
	$n     = lmk_par_lecon();
	arsort( $n );
	foreach ( $n as $id => $nb ) {
		$p = get_post( $id );
		$x = $p && 'publish' === $p->post_status ? get_post_meta( $id, '_lecon', true ) : null;
		if ( ! is_array( $x ) ) {
			continue;
		}
		$total += $nb;
		if ( count( $cours ) < 3 ) {
			$cours[] = array( 'titre' => lmc_l( $x, 'titre', $l ), 'classes' => implode( ' · ', $x['classes'] ), 'url' => lmc_url( get_userdata( $p->post_author )->user_nicename, $l, true ), 'n' => $nb );
		}
	}
	$roles = count_users();
	$r     = array(
		'visiteurs' => wp_date( 'Y-m-d' ) < LMK_LANCEMENT ? null : lmk_visiteurs(),
		'etudiants' => isset( $roles['avail_roles']['contributor'] ) ? (int) $roles['avail_roles']['contributor'] : 0,
		'documents' => $total,
		'lus'       => lmk_plus_lus( $l ),
		'cours'     => $cours,
	);
	set_transient( "lmk_publics_$l", $r, 2 * MINUTE_IN_SECONDS );
	return $r;
}

/* Appelée par lmedia-compteurs.js à chaque page du journal. Avant l'accès réservé de lmedia-reglages.php : les visiteurs n'ont pas de compte. */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['compteur'] ) ) {
		return;
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		wp_send_json( array(), 405 );
	}
	$l     = lmc_champ( 'l' ) === 'fr' ? 'fr' : 'ar';
	$cle   = lmk_cle( lmc_champ( 'page' ) );
	$jour  = wp_date( 'Y-m-d' );
	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	$venu  = isset( $_COOKIE['lmk_j'] ) && $jour === $_COOKIE['lmk_j'];
	$lu    = $cle && '1' === lmc_champ( 'lu' );
	$compte = '1' === lmc_champ( 'cookies' ) && ( ! $venu || $lu )
		&& $agent && ! preg_match( '/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit|whatsapp/i', $agent )
		&& ( ! isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) || 'same-origin' === $_SERVER['HTTP_SEC_FETCH_SITE'] ) && lmk_permis();
	if ( $compte ) {
		lmk_visite();
		if ( $lu ) {
			lmk_ajouter( $cle );
		}
	}
	wp_send_json( array( 'lectures' => $cle ? lmk_total( $cle ) : 0, 'compte' => $compte ) + ( '1' === lmc_champ( 'une' ) ? lmk_publics( $l ) : array() ) );
}, -20 );

/* Un appareil compte une fois par jour. */
function lmk_visite() {
	$jour = wp_date( 'Y-m-d' );
	if ( isset( $_COOKIE['lmk_j'] ) && $jour === $_COOKIE['lmk_j'] ) {
		return;
	}
	lmk_ajouter( 'visite' );
	setcookie( 'lmk_j', $jour, array( 'expires' => time() + DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
}
/* Un étudiant ou un professeur connecté qui va droit aux cours ou à l'espace d'écriture est aussi un visiteur. */
add_action( 'template_redirect', function () {
	if ( 'GET' === $_SERVER['REQUEST_METHOD'] && is_user_logged_in() && ( isset( $_GET['cours'] ) || isset( $_GET['mes-cours'] ) || isset( $_GET['ecrire'] ) ) ) {
		lmk_visite();
	}
}, -20 );

/* Frein aux abus. L'adresse Internet n'est pas gardée : seule une empreinte, effacée au bout d'une heure. */
function lmk_permis() {
	$c = 'lmk_f_' . substr( hash_hmac( 'sha256', isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '', wp_salt() . gmdate( 'YmdH' ) ), 0, 20 );
	$n = (int) get_transient( $c );
	if ( $n >= LMK_LIMITE ) {
		return false;
	}
	set_transient( $c, $n + 1, HOUR_IN_SECONDS );
	return true;
}

/* ---------- Onglet « Chiffres » de l'espace du professeur (lmedia-cours.php) ---------- */
function lmk_tableau( $uid, $l ) {
	global $wpdb;
	$t    = function ( $c ) use ( $l ) { return esc_html( lmk_t( $c, $l ) ); };
	$lus  = lmk_plus_lus( $l );
	$gens = array();
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . lmk_table( 'documents' ) . ' ORDER BY derniere DESC' ) as $x ) {
		$gens[ $x->lecon ][ $x->piece ][] = $x;
	}
	echo '<section class="fiche"><h2>' . $t( 'mes' ) . '</h2><p><small>' . $t( 'prive' ) . '</small></p><ul class="miennes">';
	foreach ( lmc_lecons( $uid ) as $x ) {
		echo '<li><strong class="niveau">' . esc_html( implode( ' ', $x['classes'] ) ) . '</strong><div><b dir="auto">' . esc_html( lmc_l( $x, 'titre', $l ) ) . '</b>';
		$rien = true;
		foreach ( array( 'presentation', 'cours' ) as $piece ) {
			if ( empty( $gens[ $x['id'] ][ $piece ] ) ) {
				continue;
			}
			$rien  = false;
			$liste = $gens[ $x['id'] ][ $piece ];
			$nom   = lmc_t( $piece . ( 'atelier' === $x['type'] ? '_a' : '' ), $l );
			echo '<details class="qui"><summary><span><b>' . esc_html( $nom ) . '</b> · ' . $t( 'telecharge' ) . ' ' . array_sum( array_column( $liste, 'fois' ) ) . ' · ' . $t( 'personnes' ) . ' ' . count( $liste ) . '</span></summary><ul>';
			foreach ( $liste as $g ) {
				$u = get_userdata( $g->compte );
				if ( $u ) {
					echo '<li><bdi>' . esc_html( $u->display_name ) . '</bdi>' . ( preg_match( '/\bS[1-6]\b/', $u->description, $m ) ? ' <b class="niv">' . $m[0] . '</b>' : '' ) . ' <small>' . esc_html( lmc_date( substr( $g->derniere, 0, 10 ), $l ) ) . '</small></li>';
				}
			}
			echo '</ul></details>';
		}
		echo ( $rien ? '<small>' . $t( 'personne' ) . '</small>' : '' ) . '</div></li>';
	}
	echo '</ul></section><section class="fiche"><h2>' . $t( 'site' ) . '</h2><div class="chiffres">';
	foreach ( array( 'visiteurs' => lmk_visiteurs(), 'jour' => lmk_total( 'visite', 1 ), 'semaine' => lmk_total( 'visite', 7 ) ) as $c => $n ) {
		echo '<p><strong>' . number_format_i18n( $n ) . '</strong>' . $t( $c ) . '</p>';
	}
	echo '</div><h3>' . $t( 'lus' ) . '</h3>' . ( $lus ? '<ol class="lus">' : '<p class="rien">' . $t( 'aucun' ) . '</p>' );
	foreach ( $lus as $a ) {
		echo '<li><a dir="auto" href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['titre'] ) . '</a> <small>' . $t( 'lectures' ) . ' ' . $a['n'] . '</small></li>';
	}
	echo ( $lus ? '</ol>' : '' ) . '</section>';
}

/* ---------- Mise en place dans les pages du journal ---------- */
function lmk_pages() { return array_merge( glob( lmk_racine() . '*.html' ), glob( lmk_racine() . 'articles/modele-*.html' ) ); }
function lmk_ecrire( $f, $h ) {
	$ok = is_writable( $f ) && strlen( $h ) === file_put_contents( $f, $h, LOCK_EX );
	echo ( $ok ? 'OK ' : 'ECHEC ' ) . basename( $f ) . "\n";
}
function lmk_installer() {
	foreach ( lmk_pages() as $f ) {
		$h = file_get_contents( $f );
		$i = strripos( $h, '</body>' );
		if ( false !== $i && false === strpos( $h, LMK_SCRIPT ) ) {
			lmk_ecrire( $f, substr( $h, 0, $i ) . LMK_SCRIPT . substr( $h, $i ) );
		}
	}
}
function lmk_retirer() {
	foreach ( lmk_pages() as $f ) {
		$h = file_get_contents( $f );
		if ( false !== strpos( $h, LMK_SCRIPT ) ) {
			lmk_ecrire( $f, str_replace( LMK_SCRIPT, '', $h ) );
		}
	}
}
