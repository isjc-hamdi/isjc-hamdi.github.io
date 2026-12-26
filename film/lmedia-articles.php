<?php
/**
 * Plugin Name: LMEDIA, écrire un article simplement
 * Description: Une page simple, en arabe et en français, pour écrire un article (/ecrire/) et l'envoyer à la relecture, et une page de relecture pour les professeurs. Les articles restent des articles WordPress ordinaires.
 * Version: 0.9
 *
 * À placer dans redaction/wp-content/mu-plugins/, à côté de lmedia-cours.php, dont elle reprend l'habillage et la connexion, et de lmedia-journal.php, qui fait paraître les articles dans le journal.
 * L'adresse courte est ecrire/index.php, à la racine du journal.
 * Article : titre, texte, rubrique et langue ; première photo = image mise en avant ; autres photos puis vidéo à la fin du texte.
 * Remarques : les « commentaires éditoriaux » de PublishPress Planner, visibles aussi dans WordPress.
 */

defined( 'ABSPATH' ) || exit;

const LMA_REMARQUE = 'editorial-comment';

/* ---------- Adresses et droits ---------- */
function lma_url( $args = array() ) { return add_query_arg( array( 'ecrire' => 1 ) + $args, home_url( '/' ) ); }
function lma_correcteur() { return current_user_can( 'edit_others_posts' ); }
/* L'étudiant choisit le professeur qui relit : numéro du compte dans _lmedia_prof. Chaque professeur voit les articles qui lui sont envoyés et ceux sans choix ; les comptes nommés ici voient tout. */
const LMA_PROF      = '_lmedia_prof';
const LMA_VOIT_TOUT = array( 'hassan.habibi' );
function lma_voit_tout() { return in_array( wp_get_current_user()->user_login, LMA_VOIT_TOUT, true ); }
function lma_nom_prof( $id, $l ) { return $id && get_userdata( $id ) ? lmc_l( lmc_profil( $id ), 'nom', $l ) : ''; }
function lma_profs( $l ) {
	$r = array();
	foreach ( get_users( array( 'capability' => 'edit_others_posts', 'fields' => 'ID', 'orderby' => 'display_name' ) ) as $id ) {
		$r[ (int) $id ] = lma_nom_prof( $id, $l );
	}
	return $r;
}

/* ---------- Textes ---------- */
function lma_t( $cle, $l ) {
	static $t = array(
		'page'       => array( 'كتابة مقال', 'Écrire un article' ),
		'mes'        => array( 'مقالاتي', 'Mes articles' ),
		'relire'     => array( 'مقالات للمراجعة', 'À relire' ),
		'bonjour'    => array( 'مرحبًا', 'Bonjour' ),
		'nouveau'    => array( 'مقال جديد', 'Nouvel article' ),
		'modif'      => array( 'تعديل المقال', 'Modifier l’article' ),
		'connexion'  => array( 'ادخل بحسابك في LMEDIA لكتابة مقالك.', 'Connectez-vous avec votre compte LMEDIA pour écrire votre article.' ),
		'guide'      => array( 'كيف تكتب مقالك؟', 'Comment écrire ton article ?' ),
		'aucun'      => array( 'لم تكتب أي مقال بعد.', 'Vous n’avez pas encore écrit d’article.' ),
		'langue'     => array( 'لغة المقال', 'Langue de l’article' ),
		'titre'      => array( 'العنوان', 'Titre' ),
		'texte'      => array( 'النص', 'Texte' ),
		'texte_aide' => array( 'اكتب هنا، أو الصق نصك من Word أو واتساب.', 'Écrivez ici, ou collez votre texte depuis Word ou WhatsApp.' ),
		'photos'     => array( 'الصور', 'Photos' ),
		'photos_aide'=> array( 'الصورة الأولى هي الصورة الرئيسية للمقال.', 'La première photo est la photo principale de l’article.' ),
		'photo_plus' => array( 'أضف صورًا', 'Ajouter des photos' ),
		'legende'    => array( 'من يظهر في الصورة؟ أين؟ ومن التقطها؟', 'Qui voit-on, où, et qui a pris la photo ?' ),
		'principale' => array( 'الصورة الرئيسية', 'Photo principale' ),
		'premiere'   => array( 'اجعلها الرئيسية', 'Mettre en principale' ),
		'podcast'    => array( 'إضافة بودكاست أو برنامج', 'Ajouter un podcast ou une émission' ),
		'p_source'   => array( 'ماذا تضيف؟', 'Que voulez-vous ajouter ?' ),
		'p_externe'  => array( 'بودكاست خارجي (إذاعة، قناة، موقع)', 'Podcast externe (radio, chaîne, site)' ),
		'p_prof'     => array( 'بودكاست أستاذ من المعهد', 'Podcast d’un professeur de l’Institut' ),
		'p_studio'   => array( 'برنامج من استوديو المعهد (فيديو يوتيوب أفقي)', 'Émission du studio de l’Institut (vidéo YouTube horizontale)' ),
		'e_studio'   => array( 'برنامج الاستوديو يحتاج إلى رابط فيديو أفقي من يوتيوب.', 'Pour une émission du studio, mettez le lien d’une vidéo YouTube horizontale.' ),
		'p_lien'     => array( 'الرابط', 'Lien' ),
		'p_lien_aide'=> array( 'من يوتيوب أو Spotify أو Apple Podcasts أو SoundCloud. الأفضل فيديو أفقي.', 'YouTube, Spotify, Apple Podcasts ou SoundCloud. En vidéo, de préférence horizontale.' ),
		'p_titre'    => array( 'العنوان', 'Titre' ),
		'p_auteur'   => array( 'صاحب العمل أو اسم البرنامج', 'Auteur ou nom de l’émission' ),
		'p_auteur_aide' => array( 'يظهر هذا الاسم تحت العنوان.', 'Ce nom paraît sous le titre.' ),
		'p_texte'    => array( 'تقديم قصير (اختياري)', 'Courte présentation (facultatif)' ),
		'p_langue'   => array( 'اللغة', 'Langue' ),
		'p_publier'  => array( 'نشر في الجريدة', 'Publier dans le journal' ),
		'p_note'     => array( 'يظهر فورًا في الصفحة الأولى، ويبقى الصوت في موقعه الأصلي. يمكنك سحبه في أي وقت.', 'Il paraît tout de suite sur la une ; le son reste sur son site d’origine. Vous pouvez le retirer à tout moment.' ),
		'e_podcast'  => array( 'الرابط غير صالح. يجب أن يبدأ بـ https://', 'Lien non reconnu. Il doit commencer par https://' ),
		'e_podcast_n'=> array( 'اكتب العنوان واسم صاحب العمل.', 'Écrivez le titre et le nom de l’auteur.' ),
		'm_oui'      => array( 'وضعه في خانة «اختيار هيئة التحرير»', 'Mettre en meilleur travail' ),
		'm_non'      => array( 'إزالته من «اختيار هيئة التحرير»', 'Ne plus le mettre en meilleur travail' ),
		'm_note'     => array( 'يظهر في الإطار الكبير أسفل الصفحة الأولى، مكان العمل المختار سابقًا، إلى أن تختاروا غيره.', 'Il prend le grand cadre en bas de la une, à la place du précédent, jusqu’au prochain choix.' ),
		'm_note_non' => array( 'هذا المقال معروض الآن في الإطار الكبير أسفل الصفحة الأولى.', 'Cet article occupe en ce moment le grand cadre en bas de la une.' ),
		's_est_v'    => array( 'يُعرض هذا الفيديو في خانة الفيديوهات العمودية.', 'Cette vidéo s’affiche avec les vidéos verticales.' ),
		's_est_h'    => array( 'يُعرض هذا الفيديو في خانة الفيديوهات الأفقية.', 'Cette vidéo s’affiche avec les vidéos horizontales.' ),
		's_en_v'     => array( 'الفيديو عمودي: صحّح', 'Elle est verticale : corriger' ),
		's_en_h'     => array( 'الفيديو أفقي: صحّح', 'Elle est horizontale : corriger' ),
		'ok_sens'    => array( 'تم تغيير مكان الفيديو.', 'La vidéo a changé de place.' ),
		'ok_meilleur'=> array( 'وُضع المقال في خانة «اختيار هيئة التحرير».', 'Article mis en meilleur travail sur la une.' ),
		'ok_meilleur_non' => array( 'أُزيل المقال من خانة «اختيار هيئة التحرير».', 'Article retiré du cadre du meilleur travail.' ),
		'enlever'    => array( 'إزالة', 'Enlever' ),
		'envoi'      => array( 'جارٍ إرسال الصورة…', 'Envoi de la photo…' ),
		'video'      => array( 'رابط فيديو أو بودكاست (اختياري)', 'Lien d’une vidéo ou d’un podcast (facultatif)' ),
		'video_aide' => array( 'فيديو منشور للعموم على يوتيوب (الأفضل) أو إنستغرام أو فيسبوك. يضع الموقع الفيديو العمودي أو الأفقي في مكانه. مع إنستغرام وفيسبوك، أضف صورة للمقال.', 'Vidéo publique sur YouTube (de préférence), Instagram ou Facebook. Verticale ou horizontale, le site la met à sa place. Avec Instagram ou Facebook, ajoutez une photo à l’article.' ),
		'rubrique'   => array( 'ركن المقال', 'Rubrique' ),
		'choisir'    => array( 'اختر الركن', 'Choisissez une rubrique' ),
		'prof'       => array( 'إرسال إلى', 'Envoyer à' ),
		'prof_aide'  => array( 'الأستاذ الذي سيراجع مقالك.', 'Le professeur qui relira votre article.' ),
		'prof_nom'   => array( 'الأستاذ', 'Professeur' ),
		'prof_choix' => array( 'اختر الأستاذ', 'Choisissez un professeur' ),
		'envoye_a'   => array( 'إلى:', 'À :' ),
		'enregistrer'=> array( 'حفظ', 'Enregistrer' ),
		'envoyer'    => array( 'إرسال للمراجعة', 'Envoyer à la relecture' ),
		'renvoyer'   => array( 'إعادة الإرسال للمراجعة', 'Renvoyer à la relecture' ),
		'fermer'     => array( 'رجوع', 'Retour' ),
		'aide_envoi' => array( '«حفظ» يترك المقال عندك. «إرسال للمراجعة» يرسله إلى الأستاذ الذي اخترته.', '« Enregistrer » garde l’article chez vous. « Envoyer à la relecture » le transmet au professeur choisi.' ),
		'modifier'   => array( 'تعديل', 'Modifier' ),
		'continuer'  => array( 'متابعة الكتابة', 'Continuer' ),
		'corriger'   => array( 'تصحيح المقال', 'Corriger' ),
		'lire'       => array( 'قراءة', 'Lire' ),
		'supprimer'  => array( 'حذف', 'Supprimer' ),
		'confirmer'  => array( 'نعم، احذف المقال', 'Oui, supprimer l’article' ),
		'sans_titre' => array( 'بدون عنوان', 'Sans titre' ),
		'draft'      => array( 'مسودة، لم تُرسل بعد', 'Brouillon, pas encore envoyé' ),
		'pending'    => array( 'أُرسل، في انتظار المراجعة', 'Envoyé, en attente de relecture' ),
		'a-corriger' => array( 'يحتاج إلى تصحيح', 'À corriger' ),
		'a-traduire' => array( 'مقبول، في انتظار الترجمة', 'Accepté, en attente de traduction' ),
		'publish'    => array( 'مقبول، لم يُنشر بعد في الجريدة', 'Accepté, pas encore dans le journal' ),
		'en-ligne'   => array( 'منشور في الجريدة', 'Publié dans le journal' ),
		'remarques'  => array( 'ملاحظات المراجعة', 'Remarques de relecture' ),
		'r_modifier' => array( 'تعديل هذه الملاحظات', 'Modifier ces remarques' ),
		'r_garder'   => array( 'حفظ التعديل', 'Enregistrer la modification' ),
		'ok_remarque'=> array( 'عُدّلت الملاحظات. يرى الطالب النص الجديد فقط.', 'Remarques modifiées. L’étudiant ne voit que le nouveau texte.' ),
		'e_vide_r'   => array( 'اكتب الملاحظات قبل الحفظ.', 'Écrivez les remarques avant d’enregistrer.' ),
		'attente_0'  => array( 'لا يوجد مقال في انتظار المراجعة.', 'Aucun article en attente de relecture.' ),
		'chez'       => array( 'عند الطالب للتصحيح', 'Chez l’étudiant, à corriger' ),
		'acceptes'   => array( 'المقالات المقبولة', 'Articles acceptés' ),
		'mots'       => array( 'عدد الكلمات:', 'Mots :' ),
		'decision'   => array( 'ما قرارك؟', 'Votre décision' ),
		'remarque'   => array( 'ملاحظاتك للطالب', 'Vos remarques pour l’étudiant' ),
		'remarque_aide' => array( 'ضرورية لطلب التصحيح، واختيارية لقبول المقال.', 'Nécessaires pour demander une correction, facultatives pour accepter.' ),
		'd_corriger' => array( 'طلب التصحيح', 'Demander une correction' ),
		'd_accepter' => array( 'قبول المقال', 'Accepter l’article' ),
		'd_traduire' => array( 'قبول المقال مع طلب ترجمته', 'Accepter et faire traduire' ),
		'd_note'     => array( 'المقال المقبول لا يظهر في الجريدة فورًا، بل بعد أن ينشره الأستاذ الذي اختاره الطالب.', 'Un article accepté ne paraît pas tout de suite : le professeur choisi par l’étudiant le publie ensuite.' ),
		'd_publier'  => array( 'قبول المقال ونشره في الجريدة', 'Accepter et publier dans le journal' ),
		'j_publier'  => array( 'نشر في الجريدة', 'Publier dans le journal' ),
		'j_note'     => array( 'عند النشر، يظهر المقال فورًا في الجريدة ويمكن للجميع قراءته.', 'Une fois publié, l’article paraît tout de suite dans le journal et tout le monde peut le lire.' ),
		'j_absent'   => array( 'هذا المقال ليس في الجريدة', 'Cet article n’est pas dans le journal' ),
		'j_voir'     => array( 'مشاهدة المقال في الجريدة', 'Voir dans le journal' ),
		'j_retirer'  => array( 'سحب المقال من الجريدة', 'Retirer du journal' ),
		'j_retirer_t'=> array( 'لن يراه القراء بعد ذلك. يبقى المقال محفوظًا هنا، ويمكن نشره من جديد.', 'Les lecteurs ne le verront plus. L’article reste ici et peut être publié de nouveau.' ),
		'j_retirer_oui' => array( 'نعم، اسحب المقال', 'Oui, retirer l’article' ),
		'j_modif'    => array( 'هذا المقال منشور: يظهر كل تعديل في الجريدة فور حفظه.', 'Cet article est publié : toute modification enregistrée paraît aussitôt dans le journal.' ),
		'signature'  => array( 'التوقيع في الجريدة', 'Signature dans le journal' ),
		'signature_ar' => array( 'اسم الطالب كما سيقرؤه القراء، بالحروف العربية.', 'Le nom de l’étudiant tel que les lecteurs le verront, en lettres arabes.' ),
		'signature_fr' => array( 'اسم الطالب كما سيقرؤه القراء، بالحروف اللاتينية.', 'Le nom de l’étudiant tel que les lecteurs le verront, en lettres latines.' ),
		'd_moi'      => array( 'تصحيح النص بنفسي', 'Corriger le texte moi-même' ),
		'complet'    => array( 'المحرر الكامل (WordPress)', 'Éditeur complet (WordPress)' ),
		'complet_t'  => array( 'كُتب هذا المقال في المحرر الكامل، وفيه عناصر لا تعرضها هذه الصفحة. افتحه هناك حتى لا يضيع منه شيء.', 'Cet article a été écrit dans l’éditeur complet et contient des éléments que cette page ne gère pas. Ouvrez-le là-bas pour ne rien perdre.' ),
		'video_voir' => array( 'مشاهدة الفيديو', 'Voir la vidéo' ),
		'retrouve'   => array( 'وجدنا نصًا لم يُحفظ على هذا الجهاز.', 'Un texte non enregistré a été retrouvé sur cet appareil.' ),
		'reprendre'  => array( 'استرجاعه', 'Le reprendre' ),
		'ignorer'    => array( 'لا، احذفه', 'Non, l’effacer' ),
		'b_inter'    => array( 'عنوان فرعي', 'Intertitre' ),
		'b_gras'     => array( 'خط عريض', 'Gras' ),
		'b_lien'     => array( 'رابط', 'Lien' ),
		'b_annuler'  => array( 'تراجع', 'Annuler' ),
		'lien_quoi'  => array( 'الصق الرابط', 'Collez l’adresse du lien' ),
		'lien_ok'    => array( 'إضافة الرابط', 'Ajouter le lien' ),
		'lien_non'   => array( 'إلغاء', 'Annuler' ),
		'lien_sel'   => array( 'ظلّل الكلمات أولًا، ثم اضغط «رابط».', 'Sélectionnez d’abord les mots, puis touchez « Lien ».' ),
		'ok_enregistre' => array( 'حُفظ المقال.', 'Article enregistré.' ),
		'ok_envoye'  => array( 'أُرسل المقال للمراجعة. ستجد الملاحظات هنا.', 'Article envoyé à la relecture. Les remarques s’afficheront ici.' ),
		'ok_supprime'=> array( 'حُذف المقال.', 'Article supprimé.' ),
		'ok_corriger'=> array( 'أُعيد المقال إلى الطالب مع ملاحظاتك. لا يصله بريد: أخبره بذلك.', 'Article rendu à l’étudiant avec vos remarques. Il ne reçoit pas d’e-mail : prévenez-le.' ),
		'ok_accepte' => array( 'قُبل المقال.', 'Article accepté.' ),
		'ok_publie'  => array( 'نُشر المقال في الجريدة.', 'Article publié dans le journal.' ),
		'ok_retire'  => array( 'سُحب المقال من الجريدة.', 'Article retiré du journal.' ),
		'e_signature'=> array( 'اكتب اسم الطالب كما سيظهر في الجريدة.', 'Écrivez le nom de l’étudiant tel qu’il paraîtra dans le journal.' ),
		'e_envoi'    => array( 'حُفظ المقال لكنه لم يُرسل بعد. ينقصه:', 'Article enregistré, mais pas encore envoyé. Il manque :' ),
		'e_vide'     => array( 'اكتب عنوانًا أو نصًا قبل الحفظ.', 'Écrivez un titre ou un texte avant d’enregistrer.' ),
		'e_video'    => array( 'رابط الفيديو غير صالح. يجب أن يبدأ بـ https://', 'Lien de vidéo non reconnu. Il doit commencer par https://' ),
		'e_session'  => array( 'لم يُحفظ المقال لأن الصفحة بقيت مفتوحة مدة طويلة. نصك ما زال هنا: اضغط «حفظ» مرة أخرى.', 'Article non enregistré : la page est restée ouverte trop longtemps. Votre texte est toujours là, enregistrez de nouveau.' ),
		'e_change'   => array( 'عُدّل هذا المقال في مكان آخر منذ أن فتحته. إذا حفظت الآن، ستحل نسختك محل الأخرى.', 'Cet article a été modifié ailleurs depuis que vous l’avez ouvert. Si vous enregistrez maintenant, votre version remplacera l’autre.' ),
		'e_change_v' => array( 'عرض النسخة الأخرى', 'Voir l’autre version' ),
		'e_ferme'    => array( 'لم يعد بإمكانك تعديل هذا المقال.', 'Vous ne pouvez plus modifier cet article.' ),
		'e_statut'   => array( 'تغيّرت وضعية هذا المقال. تحقق منها قبل اتخاذ القرار.', 'La situation de cet article a changé. Vérifiez-la avant de décider.' ),
		'e_remarque' => array( 'اكتب للطالب ما يجب تصحيحه.', 'Écrivez à l’étudiant ce qu’il doit corriger.' ),
		'e_photo'    => array( 'تعذّر إرسال الصورة. استعمل صورة JPG أو PNG وتحقق من الاتصال.', 'Photo non envoyée. Utilisez un JPG ou un PNG et vérifiez la connexion.' ),
		'interdit'   => array( 'هذا المقال غير متاح لك.', 'Cet article ne vous est pas accessible.' ),
		'pied'       => array( 'فضاء التحرير', 'Espace de rédaction' ),
		'cours'      => array( 'الدروس', 'Les cours' ),
	);
	return $t[ $cle ][ 'fr' === $l ? 1 : 0 ];
}

/* ---------- Article : des blocs WordPress vers les champs simples, et retour ---------- */
function lma_blocs( $html ) {
	$html = preg_replace( '~<!--.*?(?:-->|$)~s', '', $html ); // aucun bloc ne vient du texte saisi
	$html = trim( wpautop( wp_kses( $html, array( 'p' => array(), 'br' => array(), 'h2' => array(), 'h3' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'a' => array( 'href' => true ), 'ul' => array(), 'ol' => array(), 'li' => array(), 'blockquote' => array() ) ) ) );
	if ( '' === $html ) {
		return '';
	}
	$d = new DOMDocument();
	libxml_use_internal_errors( true );
	$d->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>' );
	libxml_clear_errors();
	$dedans = function ( $n ) use ( $d ) {
		$h = '';
		foreach ( $n->childNodes as $e ) {
			$h .= $d->saveHTML( $e );
		}
		return trim( $h );
	};
	$r = array();
	foreach ( $d->getElementsByTagName( 'body' )->item( 0 )->childNodes as $n ) {
		$x = $n instanceof DOMElement ? $dedans( $n ) : esc_html( trim( $n->textContent ) );
		if ( '' === trim( str_replace( "\u{a0}", ' ', html_entity_decode( wp_strip_all_tags( $x ), ENT_QUOTES, 'UTF-8' ) ) ) ) {
			continue;
		}
		switch ( $n->nodeName ) {
			case 'h2':
				$r[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$x</h2>\n<!-- /wp:heading -->";
				break;
			case 'h3':
				$r[] = "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$x</h3>\n<!-- /wp:heading -->";
				break;
			case 'ul':
			case 'ol':
				$li = '';
				foreach ( $n->childNodes as $e ) {
					if ( 'li' === $e->nodeName ) {
						$li .= "<!-- wp:list-item -->\n<li>" . $dedans( $e ) . "</li>\n<!-- /wp:list-item -->";
					}
				}
				$r[] = '<!-- wp:list' . ( 'ol' === $n->nodeName ? ' {"ordered":true}' : '' ) . " -->\n<{$n->nodeName} class=\"wp-block-list\">$li</{$n->nodeName}>\n<!-- /wp:list -->";
				break;
			case 'blockquote':
				$p = '';
				foreach ( $n->childNodes as $e ) {
					$y  = $e instanceof DOMElement ? $dedans( $e ) : esc_html( trim( $e->textContent ) );
					$p .= '' === $y ? '' : "<!-- wp:paragraph -->\n<p>$y</p>\n<!-- /wp:paragraph -->";
				}
				$r[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">$p</blockquote>\n<!-- /wp:quote -->";
				break;
			default:
				$r[] = "<!-- wp:paragraph -->\n<p>$x</p>\n<!-- /wp:paragraph -->";
		}
	}
	return implode( "\n\n", $r );
}
/* Les photos sont une liste de array( id, legende ). La première, l'image mise en avant, n'est pas répétée dans le texte. */
function lma_contenu( $texte, $photos, $video ) {
	$r = array( lma_blocs( $texte ) );
	foreach ( array_slice( $photos, 1 ) as $p ) {
		$src = wp_get_attachment_image_url( $p['id'], 'large' );
		$r[] = '<!-- wp:image {"id":' . $p['id'] . ',"sizeSlug":"large","linkDestination":"none"} -->' . "\n" . '<figure class="wp-block-image size-large"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $p['legende'] ) . '" class="wp-image-' . $p['id'] . '"/>' . ( $p['legende'] ? '<figcaption class="wp-element-caption">' . esc_html( $p['legende'] ) . '</figcaption>' : '' ) . "</figure>\n<!-- /wp:image -->";
	}
	if ( $video ) {
		$r[] = '<!-- wp:embed {"url":' . wp_json_encode( $video, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "} -->\n<figure class=\"wp-block-embed\"><div class=\"wp-block-embed__wrapper\">\n" . esc_url( $video ) . "\n</div></figure>\n<!-- /wp:embed -->";
	}
	return implode( "\n\n", array_filter( $r ) );
}
/* Ce qui se lit d'un contenu, sans les commentaires de blocs ni les classes : sert à vérifier que rien ne se perd. */
function lma_empreinte( $contenu ) {
	$c = preg_replace_callback( '~<!-- wp:embed (\{.*?\}) (/)?-->(?:.*?<!-- /wp:embed -->)?~s', function ( $m ) {
		$a = json_decode( $m[1], true );
		return '[video ' . ( isset( $a['url'] ) ? $a['url'] : '' ) . ']' . ( strpos( $m[0], '<figcaption' ) ? '[legende]' : '' );
	}, $contenu );
	$c = preg_replace_callback( '~<figure[^>]*wp-block-image.*?</figure>~s', function ( $m ) {
		preg_match( '~wp-image-(\d+)~', $m[0], $i );
		preg_match( '~<figcaption[^>]*>(.*?)</figcaption>~s', $m[0], $f );
		return '[photo ' . ( $i ? $i[1] : 0 ) . ' ' . ( $f ? $f[1] : '' ) . ']' . ( strpos( $m[0], '<a ' ) ? '[lien]' : '' );
	}, $c );
	$c = preg_replace( array( '~<!--.*?-->~s', '~ class="wp-block-(?:list|heading|quote)"~', '~<br\s*/?>~' ), array( '', '', '<br>' ), $c );
	return preg_replace( '~\s+~u', '', html_entity_decode( $c, ENT_QUOTES, 'UTF-8' ) );
}
/* Champs simples d'un article ; « simple » est faux quand il contient autre chose : on renvoie alors à l'éditeur complet. */
function lma_lire( $p ) {
	$texte  = '';
	$photos = array();
	$video  = '';
	$une    = (int) get_post_thumbnail_id( $p );
	if ( $une ) {
		$photos[] = array( 'id' => $une, 'legende' => wp_get_attachment_caption( $une ) );
	}
	foreach ( parse_blocks( $p->post_content ) as $b ) {
		if ( 'core/image' === $b['blockName'] && ! empty( $b['attrs']['id'] ) ) {
			$photos[] = array( 'id' => (int) $b['attrs']['id'], 'legende' => preg_match( '~<figcaption[^>]*>(.*?)</figcaption>~s', $b['innerHTML'], $m ) ? html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) : '' );
		} elseif ( 'core/embed' === $b['blockName'] && ! $video && ! empty( $b['attrs']['url'] ) ) {
			$video = html_entity_decode( $b['attrs']['url'], ENT_QUOTES, 'UTF-8' ); // WordPress y écrit « &amp; » pour un étudiant
		} else {
			$texte .= preg_replace( array( '~<!--.*?-->~s', '~ class="wp-block-(?:list|heading|quote)"~' ), '', serialize_block( $b ) ) . "\n";
		}
	}
	$langue = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $p->ID ) : '';
	$rub    = array_values( array_diff( wp_get_post_categories( $p->ID ), array_map( 'intval', array_keys( lma_sans_rubrique() ) ) ) );
	$v      = array( 'titre' => $p->post_title, 'texte' => trim( $texte ), 'photos' => $photos, 'video' => $video, 'langue' => 'ar' === $langue ? 'ar' : 'fr', 'rubrique' => $rub ? $rub[0] : 0, 'prof' => (int) get_post_meta( $p->ID, LMA_PROF, true ) );
	/* Sans image mise en avant, une photo du texte deviendrait la principale et quitterait le texte : ce n'est pas une perte, on la compare à part. */
	$refait      = lma_contenu( $v['texte'], $une ? $photos : array_merge( array( array( 'id' => 0, 'legende' => '' ) ), $photos ), $video );
	$v['simple'] = count( $rub ) < 2 && lma_empreinte( $refait ) === lma_empreinte( $p->post_content );
	return $v;
}

function lma_sans_rubrique() {
	$r = array();
	foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'lang' => '' ) ) as $c ) {
		if ( 0 === strpos( $c->slug, 'uncategorized' ) || 0 === strpos( $c->slug, 'non-classe' ) || (int) get_option( 'default_category' ) === $c->term_id ) {
			$r[ $c->term_id ] = 1;
		}
	}
	return $r;
}
function lma_rubriques( $langue ) {
	$r = array();
	foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'lang' => $langue ) ) as $c ) {
		$r[ $c->term_id ] = html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' );
	}
	return array_diff_key( $r, lma_sans_rubrique() );
}
function lma_remarques( $id ) {
	return get_comments( array( 'post_id' => $id, 'type' => LMA_REMARQUE, 'status' => LMA_REMARQUE, 'orderby' => 'comment_ID', 'order' => 'DESC' ) );
}
function lma_ajouter_remarque( $id, $texte ) {
	$u = wp_get_current_user();
	$n = wp_insert_comment( wp_slash( array( 'comment_post_ID' => $id, 'comment_author' => $u->display_name, 'comment_author_email' => $u->user_email, 'comment_content' => $texte, 'comment_type' => LMA_REMARQUE, 'comment_approved' => LMA_REMARQUE, 'user_id' => $u->ID, 'comment_date' => current_time( 'mysql' ), 'comment_date_gmt' => current_time( 'mysql', 1 ) ) ) );
	if ( $n ) {
		do_action( 'pp_post_insert_editorial_comment', get_comment( $n ) ); // le jour où les e-mails du serveur marchent, Planner prévient
	}
}

/* Un professeur corrige le texte de ses propres remarques, même quand l'article est déjà rendu à l'étudiant. */
function lma_remarque_a_moi( $c, $p ) {
	return $c && LMA_REMARQUE === $c->comment_type && (int) $c->comment_post_ID === (int) $p->ID && (int) $c->user_id === get_current_user_id() && lma_correcteur() && current_user_can( 'edit_post', $p->ID );
}
function lma_modifier_remarque( $p ) {
	$c = get_comment( absint( lmc_champ( 'n' ) ) );
	if ( ! lma_remarque_a_moi( $c, $p ) ) {
		return new WP_Error( 'e_statut' );
	}
	$mot = trim( lmc_champ_long( 'remarque' ) );
	if ( ! $mot ) {
		return new WP_Error( 'e_vide_r' );
	}
	$r = wp_update_comment( wp_slash( array( 'comment_ID' => $c->comment_ID, 'comment_content' => $mot ) ), true );
	return is_wp_error( $r ) ? $r : 'ok_remarque';
}

/* ---------- Qui peut modifier quoi ---------- */
/* L'étudiant modifie son brouillon, son article envoyé et son article à corriger. Accepté, l'article n'appartient plus qu'aux correcteurs. */
function lma_modifiable( $p ) {
	if ( lmj_en_ligne( $p ) && ! lmj_peut_publier( $p ) ) {
		return false; // publié : seul un professeur qui peut le publier y touche encore
	}
	return current_user_can( 'edit_post', $p->ID ) && ( lma_correcteur() || in_array( $p->post_status, array( 'draft', 'pending', 'a-corriger' ), true ) );
}
/* Situation affichée : le statut WordPress, ou « en ligne » quand l'article est dans le journal. */
function lma_situation( $p ) {
	$s = 'future' === $p->post_status ? 'publish' : $p->post_status;
	return lmj_adresse( $p ) ? 'en-ligne' : ( in_array( $s, array( 'draft', 'pending', 'a-corriger', 'a-traduire', 'publish' ), true ) ? $s : 'draft' );
}
function lma_lisible( $p ) {
	return (int) get_current_user_id() === (int) $p->post_author || lma_correcteur() && current_user_can( 'edit_post', $p->ID );
}

/* ---------- Enregistrement ---------- */
function lma_saisie() {
	$photos = array();
	$ids    = isset( $_POST['photo'] ) ? array_map( 'absint', (array) $_POST['photo'] ) : array();
	$leg    = isset( $_POST['legende'] ) ? (array) $_POST['legende'] : array();
	foreach ( $ids as $i => $id ) {
		if ( $id && wp_attachment_is_image( $id ) ) {
			$photos[ $id ] = array( 'id' => $id, 'legende' => isset( $leg[ $i ] ) && is_string( $leg[ $i ] ) ? sanitize_text_field( wp_unslash( $leg[ $i ] ) ) : '' );
		}
	}
	return array( 'titre' => lmc_champ( 'titre' ), 'texte' => isset( $_POST['texte'] ) && is_string( $_POST['texte'] ) ? wp_unslash( $_POST['texte'] ) : '', 'photos' => array_values( $photos ), 'video' => lmc_champ( 'video' ), 'langue' => 'fr' === lmc_champ( 'langue' ) ? 'fr' : 'ar', 'rubrique' => absint( lmc_champ( 'rub_' . ( 'fr' === lmc_champ( 'langue' ) ? 'fr' : 'ar' ) ) ), 'prof' => absint( lmc_champ( 'prof' ) ), 'simple' => true );
}
/* Renvoie array( id, résultat, manques ) ou une erreur. Un envoi incomplet est quand même enregistré : rien ne se perd. */
function lma_enregistrer( $p, $v ) {
	if ( $p && lmc_champ( 'lu' ) !== $p->post_modified_gmt ) {
		return new WP_Error( 'e_change' );
	}
	$texte = lma_blocs( $v['texte'] );
	if ( ! $v['titre'] && ! $texte ) {
		return new WP_Error( 'e_vide' );
	}
	$video = $v['video'] ? esc_url_raw( $v['video'], array( 'http', 'https' ) ) : '';
	if ( $v['video'] && ( ! $video || ! wp_http_validate_url( $video ) && ! preg_match( '~^https?://[\w-]+(\.[\w-]+)+(/|$)~i', $v['video'] ) || ! preg_match( '~^https?://~i', $v['video'] ) ) ) {
		return new WP_Error( 'e_video' );
	}
	/* On ne prend que ses propres photos, ou celles que l'article a déjà. */
	$deja   = $p ? array_column( lma_lire( $p )['photos'], 'id' ) : array();
	$photos = array_values( array_filter( $v['photos'], function ( $x ) use ( $deja ) {
		return in_array( $x['id'], $deja, true ) || current_user_can( 'edit_post', $x['id'] );
	} ) );
	$rub     = array_key_exists( $v['rubrique'], lma_rubriques( $v['langue'] ) ) ? $v['rubrique'] : 0;
	$prof    = array_key_exists( $v['prof'], lma_profs( 'fr' ) ) ? $v['prof'] : 0;
	$manques = array_keys( array_filter( array( 'titre' => ! $v['titre'], 'texte' => ! $texte, 'rubrique' => ! $rub, 'prof' => ! $prof ) ) );
	$envoi   = 'envoyer' === lmc_champ( 'etat' ) && ( ! $p || in_array( $p->post_status, array( 'draft', 'a-corriger' ), true ) );
	$statut  = $envoi && ! $manques ? 'pending' : ( $p ? $p->post_status : 'draft' );
	$donnees = array( 'post_title' => $v['titre'], 'post_content' => lma_contenu( $v['texte'], $photos, $video ), 'post_status' => $statut, 'post_type' => 'post' );
	$id      = $p ? wp_update_post( wp_slash( array( 'ID' => $p->ID ) + $donnees ), true ) : wp_insert_post( wp_slash( $donnees + array( 'post_author' => get_current_user_id() ) ), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( function_exists( 'pll_set_post_language' ) ) {
		pll_set_post_language( $id, $v['langue'] );
	}
	if ( isset( $_POST['prof'] ) && ( ! $p || (int) $p->post_author === get_current_user_id() ) && ( $prof || 'pending' !== $statut ) ) {
		update_post_meta( $id, LMA_PROF, $prof );
	}
	wp_set_post_categories( $id, $rub ? array( $rub ) : array() );
	$photos ? set_post_thumbnail( $id, $photos[0]['id'] ) : delete_post_thumbnail( $id );
	foreach ( $photos as $i => $x ) {
		$f = get_post( $x['id'] );
		if ( ! current_user_can( 'edit_post', $f->ID ) ) {
			continue;
		}
		if ( $f->post_excerpt !== $x['legende'] || ! $f->post_parent ) {
			wp_update_post( wp_slash( array( 'ID' => $f->ID, 'post_excerpt' => $x['legende'], 'post_parent' => $f->post_parent ? $f->post_parent : $id ) ) );
		}
		update_post_meta( $f->ID, '_wp_attachment_image_alt', wp_slash( $x['legende'] ) );
	}
	return array( $id, $envoi && ! $manques ? 'ok_envoye' : 'ok_enregistre', $envoi ? $manques : array() );
}
function lma_recevoir_photo() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	if ( ! wp_verify_nonce( lmc_champ( '_wpnonce' ), 'lma' ) || ! current_user_can( 'upload_files' ) || empty( $_FILES['image'] ) ) {
		wp_send_json_error( null, 400 );
	}
	$f = $_FILES['image'];
	if ( ! is_string( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) || ! in_array( wp_get_image_mime( $f['tmp_name'] ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		wp_send_json_error( null, 400 );
	}
	$id = media_handle_upload( 'image', 0 );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( null, 400 );
	}
	wp_send_json_success( array( 'id' => $id, 'src' => wp_get_attachment_image_url( $id, 'medium' ) ) );
}
function lma_decider( $p ) {
	$suite = array( 'corriger' => 'a-corriger', 'accepter' => 'publish', 'traduire' => 'a-traduire' );
	$d     = lmc_champ( 'decision' );
	$mot   = trim( lmc_champ_long( 'remarque' ) );
	if ( in_array( $d, array( 'meilleur', 'meilleur_non' ), true ) ) {
		return lmj_choisir_meilleur( $p, 'meilleur' === $d );
	}
	if ( in_array( $d, array( 'sens_v', 'sens_h' ), true ) ) {
		return lmj_choisir_sens( $p, 'sens_v' === $d );
	}
	if ( in_array( $d, array( 'publier', 'retirer' ), true ) ) {
		return lmc_champ( 'lu' ) !== $p->post_modified_gmt ? new WP_Error( 'e_statut' ) : ( 'publier' === $d ? lmj_publier( $p ) : lmj_retirer( $p ) );
	}
	if ( ! isset( $suite[ $d ] ) || 'pending' !== $p->post_status || lmc_champ( 'lu' ) !== $p->post_modified_gmt ) {
		return new WP_Error( 'e_statut' );
	}
	if ( 'corriger' === $d && ! $mot ) {
		return new WP_Error( 'e_remarque' );
	}
	if ( 'accepter' === $d && ! current_user_can( 'publish_posts' ) ) {
		return new WP_Error( 'e_statut' );
	}
	/* Accepter, c'est publier, pour le professeur de l'article ; sauf un article déjà mis en page à la main. */
	if ( 'accepter' === $d && lmj_peut_publier( $p ) && ! lmj_a_la_main( $p ) ) {
		$r = lmj_publier( $p );
		if ( ! is_wp_error( $r ) && $mot ) {
			lma_ajouter_remarque( $p->ID, $mot );
		}
		return $r;
	}
	if ( $mot ) {
		lma_ajouter_remarque( $p->ID, $mot );
	}
	$r = wp_update_post( array( 'ID' => $p->ID, 'post_status' => $suite[ $d ] ), true );
	return is_wp_error( $r ) ? $r : ( 'corriger' === $d ? 'ok_corriger' : 'ok_accepte' );
}

/* ---------- Entrée et aiguillage ---------- */
/* Appelée par /ecrire/index.php : l'adresse courte, dans le menu du journal. */
function lma_entree() {
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	wp_safe_redirect( lma_url( array( 'l' => lmc_langue() ) ) );
	exit;
}
/* L'ancien lien « Publier un article », gardé en mémoire par un navigateur, visait le tableau de bord : venu d'une page du journal, tout le monde arrive ici, administrateur compris. WordPress reste ouvert à l'administrateur par son adresse ou par le lien en bas des articles reçus. */
add_action( 'init', function () {
	$de  = isset( $_SERVER['HTTP_REFERER'] ) ? wp_parse_url( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : array();
	$ici = wp_parse_url( home_url( '/' ) );
	if ( is_admin() && 'index.php' === $GLOBALS['pagenow'] && 'GET' === $_SERVER['REQUEST_METHOD'] && ! empty( $de['host'] ) && $de['host'] === $ici['host'] && 0 !== strpos( isset( $de['path'] ) ? $de['path'] : '/', $ici['path'] ) ) {
		nocache_headers();
		wp_safe_redirect( lma_url( array( 'l' => strpos( isset( $de['path'] ) ? $de['path'] : '', 'ar.html' ) ? 'ar' : 'fr' ) ) );
		exit;
	}
} );
/* Le tableau de bord de WordPress (ancien lien gardé par un navigateur) mène aussi à cette page, sauf pour l'administrateur. */
add_action( 'load-index.php', function () {
	if ( current_user_can( 'edit_posts' ) && ! current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( lma_url() );
		exit;
	}
} );
/* Après connexion sans page demandée, tout le monde sauf l'administrateur arrive ici plutôt que dans WordPress. */
add_filter( 'login_redirect', function ( $vers, $demande, $u ) {
	if ( $u instanceof WP_User && $u->has_cap( 'edit_posts' ) && ! $u->has_cap( 'manage_options' ) && ( ! $demande || untrailingslashit( $demande ) === untrailingslashit( admin_url() ) ) ) {
		return lma_url();
	}
	return $vers;
}, 20, 3 );
add_filter( 'login_message', function ( $m ) {
	$r = isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : '';
	return preg_match( '~[?&]ecrire=~', $r ) ? $m . '<p class="message" dir="auto">' . esc_html( lma_t( 'connexion', strpos( $r, 'l=fr' ) ? 'fr' : 'ar' ) ) . '</p>' : $m;
} );

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['ecrire'] ) ) {
		return;
	}
	$l   = lmc_langue();
	$vue = isset( $_GET['o'] ) && in_array( $_GET['o'], array( 'article', 'lire', 'relire', 'mes', 'photo', 'podcast' ), true ) ? $_GET['o'] : '';
	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	lmc_exiger_compte( lma_url( array_filter( array( 'l' => $l, 'o' => 'photo' === $vue ? '' : $vue, 'id' => $id ) ) ) );
	$interdit = function () use ( $l ) { wp_die( esc_html( lma_t( 'interdit', $l ) ), '', array( 'response' => 403 ) ); };
	if ( ! current_user_can( 'edit_posts' ) ) {
		$interdit();
	}
	$poste = 'POST' === $_SERVER['REQUEST_METHOD'];
	if ( 'photo' === $vue ) {
		$poste ? lma_recevoir_photo() : $interdit();
	}
	$p = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || 'post' !== $p->post_type || in_array( $p->post_status, array( 'trash', 'auto-draft' ), true ) || ! lma_lisible( $p ) ) ) {
		$interdit();
	}
	if ( 'lire' === $vue && ! $p || in_array( $vue, array( 'relire', 'podcast' ), true ) && ! ( lma_correcteur() && current_user_can( 'publish_posts' ) ) ) {
		$vue = '';
	}
	if ( ! $vue ) {
		$vue = lma_correcteur() ? 'relire' : 'mes';
	}
	$aller = function ( $args ) use ( $l ) { wp_safe_redirect( lma_url( $args + array( 'l' => $l ) ) ); exit; };
	$erreur = '';
	$v      = null;
	if ( $poste ) {
		$bon = wp_verify_nonce( lmc_champ( '_wpnonce' ), 'lma' );
		if ( 'article' === $vue ) {
			if ( $p && ! lma_modifiable( $p ) ) {
				$interdit();
			}
			if ( $p && ! lma_lire( $p )['simple'] ) {
				$aller( array( 'o' => 'article', 'id' => $p->ID ) );
			}
			$v = lma_saisie();
			$r = $bon ? lma_enregistrer( $p, $v ) : new WP_Error( 'e_session' );
			if ( ! is_wp_error( $r ) ) {
				$autrui = $p && (int) $p->post_author !== get_current_user_id();
				if ( 'ok_envoye' === $r[1] ) {
					$aller( array( 'o' => 'mes', 'fait' => $r[1] ) );
				}
				$aller( array( 'o' => $autrui ? 'lire' : 'article', 'id' => $r[0], 'fait' => $r[1] ) + ( $r[2] ? array( 'manque' => implode( ',', $r[2] ) ) : array() ) );
			}
			$erreur = $r->get_error_code();
		} elseif ( ! $bon ) {
			$erreur = 'e_session';
		} elseif ( 'podcast' === $vue ) {
			$r = lmj_podcast_ajouter();
			if ( ! is_wp_error( $r ) ) {
				$aller( array( 'o' => 'lire', 'id' => $r, 'fait' => 'ok_publie' ) );
			}
			$erreur = $r->get_error_code();
		} elseif ( 'lire' === $vue && lma_correcteur() && 'remarque' === lmc_champ( 'decision' ) ) {
			$r = lma_modifier_remarque( $p );
			if ( ! is_wp_error( $r ) ) {
				$aller( array( 'o' => 'lire', 'id' => $p->ID, 'fait' => $r ) );
			}
			$erreur = $r->get_error_code();
		} elseif ( 'lire' === $vue && lma_correcteur() ) {
			$r = lma_decider( $p );
			if ( ! is_wp_error( $r ) ) {
				$aller( in_array( $r, array( 'ok_publie', 'ok_retire', 'ok_meilleur', 'ok_meilleur_non', 'ok_sens' ), true ) ? array( 'o' => 'lire', 'id' => $p->ID, 'fait' => $r ) : array( 'o' => 'relire', 'fait' => $r ) );
			}
			$erreur = $r->get_error_code();
		} elseif ( 'mes' === $vue && $p && 'draft' === $p->post_status && (int) $p->post_author === get_current_user_id() && current_user_can( 'delete_post', $p->ID ) ) {
			wp_trash_post( $p->ID );
			$aller( array( 'o' => 'mes', 'fait' => 'ok_supprime' ) );
		} else {
			$interdit();
		}
	}
	if ( 'article' === $vue && $p && ! lma_modifiable( $p ) ) {
		$vue = 'lire';
	}
	lma_page( $l, $vue, $p, $v, $erreur );
	exit;
}, -10 );

/* ---------- Pages ---------- */
function lma_date( $d, $l ) { return lmc_date( substr( $d, 0, 10 ), $l ); }
function lma_nom( $uid ) { $u = get_userdata( $uid ); return $u ? $u->display_name : ''; }

function lma_page( $l, $vue, $p, $v, $erreur ) {
	$t    = function ( $c ) use ( $l ) { return esc_html( lma_t( $c, $l ) ); };
	$lien = function ( $o, $args = array() ) use ( $l ) { return esc_url( lma_url( array( 'l' => $l, 'o' => $o ) + $args ) ); };
	$moi  = get_current_user_id();
	$nb   = lma_correcteur() ? count( lma_liste( array( 'pending' ) ) ) : 0;
	$ici  = array_filter( array( 'l' => 'fr' === $l ? 'ar' : 'fr', 'o' => $vue, 'id' => $p ? $p->ID : 0 ) );
	lmc_tete( lma_t( 'page', $l ), $l, lma_url( $ici ), 'articles' );
	lma_style();
	/* Un professeur retrouve ici les onglets de son espace. */
	$espace = lma_correcteur() && function_exists( 'lmc_onglets' );
	echo '<main class="bande"><div class="titre"><div><h1>' . ( $espace ? esc_html( lmc_t( 'mes', $l ) ) : $t( 'page' ) ) . '</h1><p>' . $t( 'bonjour' ) . ' <bdi>' . esc_html( $espace ? lmc_l( lmc_profil( $moi ), 'nom', $l ) : lma_nom( $moi ) ) . '</bdi></p></div>';
	if ( $espace && 'relire' === $vue ) {
		echo '<div class="actions"><a class="btn" href="' . $lien( 'mes' ) . '">' . $t( 'mes' ) . '</a><a class="btn" href="' . $lien( 'podcast' ) . '">' . $t( 'podcast' ) . '</a><a class="btn" href="' . $lien( 'article' ) . '">' . $t( 'nouveau' ) . '</a></div>';
	} elseif ( ! in_array( $vue, array( 'article', 'lire', 'podcast' ), true ) ) {
		echo '<a class="btn or grand" href="' . $lien( 'article' ) . '">' . $t( 'nouveau' ) . '</a>';
	}
	echo '</div>';
	if ( $espace ) {
		lmc_onglets( 'articles', $l );
	} elseif ( lma_correcteur() ) {
		$actif = 'relire' === $vue || $p && (int) $p->post_author !== $moi ? 'relire' : 'mes';
		echo '<nav class="onglets">';
		foreach ( array( 'relire', 'mes' ) as $o ) {
			echo '<a href="' . $lien( $o ) . '"' . ( $actif === $o ? ' aria-current="page"' : '' ) . '>' . $t( $o ) . ( 'relire' === $o && $nb ? ' <span class="nb">' . $nb . '</span>' : '' ) . '</a>';
		}
		echo '</nav>';
	}
	$fait = isset( $_GET['fait'] ) && is_string( $_GET['fait'] ) && in_array( $_GET['fait'], array( 'ok_enregistre', 'ok_envoye', 'ok_supprime', 'ok_corriger', 'ok_accepte', 'ok_remarque', 'ok_publie', 'ok_retire', 'ok_meilleur', 'ok_meilleur_non', 'ok_sens' ), true ) && ! $erreur ? $_GET['fait'] : '';
	$manq = isset( $_GET['manque'] ) && is_string( $_GET['manque'] ) ? array_intersect( array( 'titre', 'texte', 'rubrique', 'prof' ), explode( ',', $_GET['manque'] ) ) : array();
	if ( $erreur ) {
		echo '<p class="avis non" role="alert">' . ( 0 === strpos( $erreur, 'e_' ) ? $t( $erreur ) : esc_html( $erreur ) ) . ( 'e_change' === $erreur ? ' <a target="_blank" href="' . $lien( 'lire', array( 'id' => $p->ID ) ) . '">' . $t( 'e_change_v' ) . '</a>' : '' ) . '</p>';
	} elseif ( $fait && $manq ) {
		echo '<p class="avis non" role="alert">' . $t( 'e_envoi' ) . ' ' . implode( 'fr' === $l ? ', ' : '، ', array_map( function ( $x ) use ( $t ) { return $t( 'prof' === $x ? 'prof_nom' : $x ); }, $manq ) ) . '.</p>';
	} elseif ( $fait ) {
		echo '<p class="avis ok" role="status">' . $t( $fait ) . '</p>';
	}
	if ( 'article' === $vue ) {
		lma_page_article( $l, $t, $lien, $p, $v, $erreur );
	} elseif ( 'podcast' === $vue ) {
		lmj_page_podcast( $l, $t, $lien );
	} elseif ( 'lire' === $vue ) {
		lma_page_lire( $l, $t, $lien, $p, $erreur );
	} elseif ( 'relire' === $vue ) {
		lma_guide( $t, $l, false );
		foreach ( array( 'relire' => array( 'pending' ), 'chez' => array( 'a-corriger' ), 'acceptes' => array( 'publish', 'a-traduire' ) ) as $titre => $statuts ) {
			$liste = lma_liste( $statuts );
			if ( $liste || 'relire' === $titre ) {
				echo '<section class="fiche etroite groupe"><h2>' . $t( $titre ) . '</h2>';
				lma_page_liste( $l, $t, $lien, $liste, 'attente_0', true );
				echo '</section>';
			}
		}
	} else {
		lma_guide( $t, $l );
		echo '<section class="fiche etroite groupe"><h2>' . $t( 'mes' ) . '</h2>';
		lma_page_liste( $l, $t, $lien, lma_liste( array( 'a-corriger', 'draft', 'pending', 'a-traduire', 'publish', 'future' ), $moi ), 'aucun', false );
		echo '</section>';
	}
	if ( lma_correcteur() && 'relire' === $vue ) {
		echo '<p class="complet"><a href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . $t( 'complet' ) . '</a></p>';
	}
	echo '</main>';
	if ( $fait && 'ok_supprime' !== $fait ) {
		/* Enregistré : la copie de secours de cet appareil ne sert plus. */
		echo '<script>for(const k of Object.keys(localStorage))if(k==="lma-' . $moi . '-0"' . ( $p ? '||k==="lma-' . $moi . '-' . $p->ID . '"' : '||k===sessionStorage.lmaEnvoi' ) . ')localStorage.removeItem(k)</script>';
	}
	echo '<footer><div class="bande"><span>' . esc_html( lmc_t( 'isjc', $l ) ) . '</span><span>' . $t( 'pied' ) . '</span></div></footer></body></html>';
}

/* Vidéo guide, une par langue : ecrire/guide.mp4 et guide.jpg en arabe, guide-fr.mp4 et guide-fr.jpg en français (à défaut, la vidéo arabe). Rien ne paraît sans vidéo. Ouverte la première fois, elle reste repliée ensuite si on la replie. */
function lma_guide( $t, $l, $ouvert = true ) {
	$ou  = dirname( untrailingslashit( ABSPATH ) ) . '/ecrire/';
	$nom = 'fr' === $l && is_file( $ou . 'guide-fr.mp4' ) ? 'guide-fr' : 'guide';
	if ( ! is_file( "$ou$nom.mp4" ) ) {
		return;
	}
	$url = function ( $f ) use ( $ou ) { return esc_url( dirname( untrailingslashit( home_url() ) ) . '/ecrire/' . $f . '?v=' . filemtime( $ou . $f ) ); };
	echo '<details class="fiche etroite guide"' . ( $ouvert ? ' open' : '' ) . '><summary>' . $t( 'guide' ) . '</summary><video controls playsinline preload="none"' . ( is_file( "$ou$nom.jpg" ) ? ' poster="' . $url( "$nom.jpg" ) . '"' : '' ) . ' src="' . $url( "$nom.mp4" ) . '"></video></details>';
	echo '<script>{const d=document.querySelector(".guide");try{if(localStorage.lmaGuide)d.open=false}catch(_){}d.addEventListener("toggle",()=>{if(!d.open)d.querySelector("video").pause();try{d.open?localStorage.removeItem("lmaGuide"):localStorage.lmaGuide=1}catch(_){}})}</script>';
}

function lma_liste( $statuts, $auteur = 0 ) {
	$moi    = get_current_user_id();
	/* L'administrateur et le rédacteur en chef voient tous les articles acceptés, quel que soit le professeur choisi. */
	$acceptes = array( 'publish', 'a-traduire' ) === $statuts && lmj_responsable();
	$filtre = $auteur || $acceptes || lma_voit_tout() ? 0 : array( 'relation' => 'OR', array( 'key' => LMA_PROF, 'compare' => 'NOT EXISTS' ), array( 'key' => LMA_PROF, 'value' => array( 0, $moi ), 'compare' => 'IN' ) );
	return get_posts( array_filter( array( 'post_type' => 'post', 'post_status' => $statuts, 'author' => $auteur, 'meta_query' => $filtre, 'numberposts' => 200, 'orderby' => 'modified', 'order' => array( 'pending' ) === $statuts ? 'ASC' : 'DESC', 'lang' => '' ), function ( $x ) { return 0 !== $x; } ) );
}
function lma_page_liste( $l, $t, $lien, $liste, $vide, $relecture ) {
	if ( ! $liste ) {
		echo '<p class="rien">' . $t( $vide ) . '</p>';
		return;
	}
	echo '<ul class="miennes">';
	foreach ( $liste as $p ) {
		$s     = lma_situation( $p );
		$titre = '' === $p->post_title ? $t( 'sans_titre' ) : esc_html( $p->post_title );
		$info  = array( lma_date( $p->post_modified, $l ) );
		if ( $relecture ) {
			array_unshift( $info, lma_nom( $p->post_author ) );
		}
		$prof = lma_nom_prof( (int) get_post_meta( $p->ID, LMA_PROF, true ), $l );
		if ( $prof && 'draft' !== $s && ( ! $relecture || lma_voit_tout() ) ) {
			$info[] = lma_t( 'envoye_a', $l ) . ' ' . $prof;
		}
		$img = get_the_post_thumbnail_url( $p, 'thumbnail' );
		echo '<li>' . ( $img ? '<img class="vignette" src="' . esc_url( $img ) . '" alt="">' : '<span class="vignette"></span>' ) . '<div><b><bdi>' . $titre . '</bdi></b><small><bdi>' . implode( '</bdi> · <bdi>', array_map( 'esc_html', $info ) ) . '</bdi></small>' . ( $relecture && 'pending' === $s ? '' : '<span class="etat ' . esc_attr( $s ) . '">' . $t( $s ) . '</span>' ) . '</div>';
		if ( $relecture ) {
			echo '<a class="btn' . ( 'pending' === $s ? ' plein' : '' ) . '" href="' . $lien( 'lire', array( 'id' => $p->ID ) ) . '">' . $t( 'lire' ) . '</a>';
		} else {
			$verbe = array( 'draft' => 'continuer', 'a-corriger' => 'corriger', 'pending' => 'modifier' );
			$peut  = isset( $verbe[ $s ] ) && lma_modifiable( $p );
			echo '<a class="btn' . ( 'a-corriger' === $s ? ' plein' : '' ) . '" href="' . $lien( $peut ? 'article' : 'lire', array( 'id' => $p->ID ) ) . '">' . $t( $peut ? $verbe[ $s ] : 'lire' ) . '</a>';
			if ( 'draft' === $s && current_user_can( 'delete_post', $p->ID ) ) {
				echo '<details><summary>' . $t( 'supprimer' ) . '</summary><form method="post" action="' . $lien( 'mes', array( 'id' => $p->ID ) ) . '">' . wp_nonce_field( 'lma', '_wpnonce', false, false ) . '<button class="rouge">' . $t( 'confirmer' ) . '</button></form></details>';
			}
		}
		echo '</li>';
	}
	echo '</ul>';
}
function lma_page_remarques( $l, $t, $p, $lien = null ) {
	$r = $p ? lma_remarques( $p->ID ) : array();
	if ( ! $r ) {
		return;
	}
	echo '<section class="remarques"><h2>' . $t( 'remarques' ) . '</h2>';
	foreach ( $r as $c ) {
		echo '<div><small><bdi>' . esc_html( $c->comment_author ) . '</bdi> · ' . esc_html( lma_date( $c->comment_date, $l ) ) . '</small><p dir="auto">' . nl2br( esc_html( wp_strip_all_tags( $c->comment_content ) ) ) . '</p>';
		if ( $lien && lma_remarque_a_moi( $c, $p ) ) {
			$rate = 'remarque' === lmc_champ( 'decision' ) && (int) lmc_champ( 'n' ) === (int) $c->comment_ID;
			echo '<details class="retouche"' . ( $rate ? ' open' : '' ) . '><summary>' . $t( 'r_modifier' ) . '</summary><form method="post" action="' . $lien( 'lire', array( 'id' => $p->ID ) ) . '">' . wp_nonce_field( 'lma', '_wpnonce', false, false ) . '<input type="hidden" name="n" value="' . (int) $c->comment_ID . '"><textarea name="remarque" rows="12" dir="auto" aria-label="' . $t( 'remarque' ) . '">' . esc_textarea( $rate ? lmc_champ_long( 'remarque' ) : wp_strip_all_tags( $c->comment_content ) ) . '</textarea><button class="btn plein" name="decision" value="remarque">' . $t( 'r_garder' ) . '</button></form></details>';
		}
		echo '</div>';
	}
	echo '</section>';
}

function lma_page_lire( $l, $t, $lien, $p, $erreur ) {
	$v     = lma_lire( $p );
	$autre = (int) $p->post_author !== get_current_user_id();
	$dir   = 'dir="' . ( 'ar' === $v['langue'] ? 'rtl' : 'ltr' ) . '" lang="' . $v['langue'] . '"';
	$photo = function ( $x ) {
		return '<figure>' . wp_get_attachment_image( $x['id'], 'large', false, array( 'alt' => $x['legende'] ) ) . ( $x['legende'] ? '<figcaption>' . esc_html( $x['legende'] ) . '</figcaption>' : '' ) . '</figure>';
	};
	$une   = get_post_thumbnail_id( $p );
	$rub   = $v['rubrique'] ? get_term( $v['rubrique'] ) : null;
	$texte = $v['simple'] ? $v['texte'] : do_blocks( $p->post_content );
	$mots  = preg_match_all( '~[\p{L}\p{N}][\p{L}\p{M}\p{N}’\'-]*~u', wp_strip_all_tags( $v['texte'] ) );
	$s     = lma_situation( $p );
	echo '<div class="relecture"><article class="papier" ' . $dir . '>';
	echo $rub ? '<p class="rub">' . esc_html( $rub->name ) . '</p>' : '';
	echo '<h2>' . ( '' === $p->post_title ? $t( 'sans_titre' ) : esc_html( $p->post_title ) ) . '</h2><p class="qui">' . esc_html( lma_nom( $p->post_author ) ) . ' · ' . esc_html( lma_date( $p->post_modified, $v['langue'] ) ) . '</p>';
	echo $une ? $photo( array( 'id' => $une, 'legende' => wp_get_attachment_caption( $une ) ) ) : '';
	echo '<div class="corps">' . wp_kses_post( $texte ) . '</div>';
	if ( $v['simple'] ) {
		foreach ( $v['photos'] as $i => $x ) {
			echo $une && 0 === $i ? '' : $photo( $x );
		}
		echo $v['video'] ? '<p><a class="btn" target="_blank" rel="noopener noreferrer" href="' . esc_url( $v['video'] ) . '">' . esc_html( lma_t( 'video_voir', $v['langue'] ) ) . '</a></p>' : '';
	}
	echo '</article><aside class="cote"><p class="situation"><span class="etat ' . esc_attr( $s ) . '">' . $t( $s ) . '</span> <small>' . $t( 'mots' ) . ' ' . (int) $mots . '</small></p>';
	if ( lma_correcteur() && 'pending' === $p->post_status ) {
		$pub = lmj_peut_publier( $p ) && ! lmj_a_la_main( $p );
		$mot = $erreur && 'remarque' !== lmc_champ( 'decision' ) ? lmc_champ_long( 'remarque' ) : '';
		echo '<form class="fiche" method="post" action="' . $lien( 'lire', array( 'id' => $p->ID ) ) . '">' . wp_nonce_field( 'lma', '_wpnonce', false, false ) . '<input type="hidden" name="lu" value="' . esc_attr( $p->post_modified_gmt ) . '"><h2>' . $t( 'decision' ) . '</h2><label>' . $t( 'remarque' ) . '<textarea name="remarque" rows="6" dir="auto">' . esc_textarea( $mot ) . '</textarea><small>' . $t( 'remarque_aide' ) . '</small></label>';
		echo $pub ? lmj_champ_signature( $p, $t, $erreur ) : '';
		echo '<div class="pile"><button class="btn plein" name="decision" value="corriger">' . $t( 'd_corriger' ) . '</button><button class="btn or" name="decision" value="accepter">' . $t( $pub ? 'd_publier' : 'd_accepter' ) . '</button><button class="btn" name="decision" value="traduire">' . $t( 'd_traduire' ) . '</button></div>' . ( lmj_a_la_main( $p ) ? '' : '<small>' . $t( $pub ? 'j_note' : 'd_note' ) . '</small>' ) . '</form>';
	}
	lmj_encadre( $p, $t, $lien( 'lire', array( 'id' => $p->ID ) ), $erreur );
	lma_page_remarques( $l, $t, $p, $lien );
	if ( lma_modifiable( $p ) ) {
		echo '<a class="btn" href="' . $lien( 'article', array( 'id' => $p->ID ) ) . '">' . $t( $autre ? 'd_moi' : 'modifier' ) . '</a>';
	}
	echo '<a class="btn" href="' . $lien( $autre ? 'relire' : 'mes' ) . '">' . $t( 'fermer' ) . '</a></aside></div>';
}

function lma_page_article( $l, $t, $lien, $p, $v, $erreur ) {
	$moi    = get_current_user_id();
	$rejoue = (bool) $v;
	if ( ! $v ) {
		$v = $p ? lma_lire( $p ) : array( 'titre' => '', 'texte' => '', 'photos' => array(), 'video' => '', 'langue' => $l, 'rubrique' => 0, 'prof' => 0, 'simple' => true );
	} else {
		$v['texte'] = wp_kses_post( $v['texte'] );
	}
	lma_page_remarques( $l, $t, $p );
	if ( ! $v['simple'] ) {
		echo '<section class="fiche etroite"><h2 dir="auto">' . esc_html( $p->post_title ) . '</h2><p>' . $t( 'complet_t' ) . '</p><p class="actions"><a class="btn or" href="' . esc_url( get_edit_post_link( $p->ID, 'raw' ) ) . '">' . $t( 'complet' ) . '</a><a class="btn" href="' . $lien( 'lire', array( 'id' => $p->ID ) ) . '">' . $t( 'lire' ) . '</a></p></section>';
		return;
	}
	$autrui = $p && (int) $p->post_author !== $moi;
	$s      = $p ? $p->post_status : 'draft';
	$d      = 'dir="' . ( 'ar' === $v['langue'] ? 'rtl' : 'ltr' ) . '" lang="' . $v['langue'] . '"';
	$carte  = function ( $x ) use ( $t ) {
		return '<li><input type="hidden" name="photo[]" value="' . esc_attr( $x['id'] ) . '"><img src="' . esc_url( $x['id'] ? wp_get_attachment_image_url( $x['id'], 'medium' ) : '' ) . '" alt=""><div><strong class="une">' . $t( 'principale' ) . '</strong><textarea name="legende[]" rows="2" dir="auto" placeholder="' . $t( 'legende' ) . '" aria-label="' . $t( 'legende' ) . '">' . esc_textarea( $x['legende'] ) . '</textarea><p><button type="button" class="lien monter">' . $t( 'premiere' ) . '</button><button type="button" class="lien enlever">' . $t( 'enlever' ) . '</button></p></div></li>';
	};
	?>
<p class="avis secours" hidden><span><?php echo $t( 'retrouve' ); ?></span> <button type="button" class="btn plein" id="reprendre"><?php echo $t( 'reprendre' ); ?></button> <button type="button" class="btn" id="ignorer"><?php echo $t( 'ignorer' ); ?></button></p>
<form class="fiche etroite article" id="article" novalidate method="post" action="<?php echo $lien( 'article', $p ? array( 'id' => $p->ID ) : array() ); ?>" data-cle="<?php echo esc_attr( 'lma-' . $moi . '-' . ( $p ? $p->ID : 0 ) ); ?>"<?php echo $rejoue ? ' data-rejoue' : ''; ?>>
	<?php wp_nonce_field( 'lma', '_wpnonce', false ); ?><input type="hidden" name="lu" value="<?php echo $p ? esc_attr( $p->post_modified_gmt ) : ''; ?>">
	<h2><?php echo $t( $p ? 'modif' : 'nouveau' ); ?></h2><?php echo $p && lmj_en_ligne( $p ) ? '<p class="avis non">' . $t( 'j_modif' ) . '</p>' : ''; ?>

	<fieldset><legend><?php echo $t( 'langue' ); ?></legend><div class="choix"><?php foreach ( array( 'ar' => 'العربية', 'fr' => 'Français' ) as $k => $n ) { echo '<label><input type="radio" name="langue" value="' . $k . '"' . checked( $v['langue'], $k, false ) . '><span lang="' . $k . '">' . $n . '</span></label>'; } ?></div></fieldset>
	<label><?php echo $t( 'titre' ); ?><textarea class="suit gros" name="titre" rows="1" <?php echo $d; ?>><?php echo esc_textarea( $v['titre'] ); ?></textarea></label>
	<div><label for="texte"><?php echo $t( 'texte' ); ?></label><small><?php echo $t( 'texte_aide' ); ?></small>
	<div class="editeur"><textarea id="texte" name="texte" rows="16" class="suit" <?php echo $d; ?>><?php echo esc_textarea( $v['texte'] ); ?></textarea>
	<div id="lienbar" hidden><input type="text" inputmode="url" id="lienurl" dir="ltr" placeholder="https://" aria-label="<?php echo $t( 'lien_quoi' ); ?>"><button type="button" class="btn plein" id="lienok"><?php echo $t( 'lien_ok' ); ?></button><button type="button" class="btn" id="liennon"><?php echo $t( 'lien_non' ); ?></button></div>
	<p id="lienaide" class="avis non" hidden><?php echo $t( 'lien_sel' ); ?></p></div></div>
	<fieldset><legend><?php echo $t( 'photos' ); ?></legend><small><?php echo $t( 'photos_aide' ); ?></small>
		<ul id="photos"><?php foreach ( $v['photos'] as $x ) { echo $carte( $x ); } ?></ul>
		<template id="carte"><?php echo $carte( array( 'id' => 0, 'legende' => '' ) ); ?></template>
		<div class="doc"><label class="depot"><span id="depot"><?php echo $t( 'photo_plus' ); ?></span><input type="file" id="fichiers" accept="image/jpeg,image/png,image/webp" multiple></label></div>
		<p class="avis non" id="photonon" role="alert" hidden><?php echo $t( 'e_photo' ); ?></p>
	</fieldset>
	<label><?php echo $t( 'video' ); ?><input name="video" type="url" dir="ltr" placeholder="https://" value="<?php echo esc_attr( $v['video'] ); ?>"><small><?php echo $t( 'video_aide' ); ?></small></label>
	<?php foreach ( array( 'ar', 'fr' ) as $k ) : ?>
	<label class="rubrique" data-l="<?php echo $k; ?>"<?php echo $k === $v['langue'] ? '' : ' hidden'; ?>><?php echo $t( 'rubrique' ); ?><select name="rub_<?php echo $k; ?>" lang="<?php echo $k; ?>"><option value="0"><?php echo $t( 'choisir' ); ?></option><?php foreach ( lma_rubriques( $k ) as $n => $nom ) { echo '<option value="' . (int) $n . '"' . selected( (int) $v['rubrique'], $n, false ) . '>' . esc_html( $nom ) . '</option>'; } ?></select></label>
	<?php endforeach; ?>
	<?php if ( ! $autrui ) : ?><label><?php echo $t( 'prof' ); ?><select name="prof"><option value="0"><?php echo $t( 'prof_choix' ); ?></option><?php foreach ( lma_profs( $l ) as $n => $nom ) { echo '<option value="' . (int) $n . '"' . selected( $v['prof'], $n, false ) . '>' . esc_html( $nom ) . '</option>'; } ?></select><small><?php echo $t( 'prof_aide' ); ?></small></label><?php endif; ?>
	<div class="actions envois"><?php if ( ! $autrui && in_array( $s, array( 'draft', 'a-corriger' ), true ) ) : ?><button class="btn or" name="etat" value="envoyer"><?php echo $t( 'a-corriger' === $s ? 'renvoyer' : 'envoyer' ); ?></button><?php endif; ?><button class="btn" name="etat" value="garder"><?php echo $t( 'enregistrer' ); ?></button><a class="btn" href="<?php echo $autrui ? $lien( 'lire', array( 'id' => $p->ID ) ) : $lien( 'mes' ); ?>"><?php echo $t( 'fermer' ); ?></a></div>
	<?php if ( ! $autrui && in_array( $s, array( 'draft', 'a-corriger' ), true ) ) : ?><small><?php echo $t( 'aide_envoi' ); ?></small><?php endif; ?>
</form>
<script src="<?php echo esc_url( includes_url( 'js/tinymce/tinymce.min.js' ) ); ?>"></script>
<script>
{
const f=document.getElementById('article'),T=<?php echo wp_json_encode( array( 'inter' => lma_t( 'b_inter', $l ), 'gras' => lma_t( 'b_gras', $l ), 'lien' => lma_t( 'b_lien', $l ), 'annuler' => lma_t( 'b_annuler', $l ), 'envoi' => lma_t( 'envoi', $l ), 'plus' => lma_t( 'photo_plus', $l ) ), JSON_HEX_TAG ); ?>;
const envoi=<?php echo wp_json_encode( lma_url( array( 'o' => 'photo' ) ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?>,cle=f.dataset.cle,$=i=>document.getElementById(i),liste=$('photos');
let ed=null,depart='',parti=false,encours=0;
const lang=()=>f.elements.langue.value;
/* Texte : l'éditeur livré avec WordPress, réduit à quatre boutons. Sans lui, le champ reste utilisable. */
const vers=e=>{const b=e.getBody();b.dir=lang()==='ar'?'rtl':'ltr';b.lang=lang()};
const pret=()=>{depart=etat();secours()};
if(window.tinymce)tinymce.init({target:$('texte'),menubar:false,statusbar:false,branding:false,skin:'lightgray',theme:'modern',plugins:'paste,lists',toolbar:'inter gras lien defaire',block_formats:'P=p',height:Math.max(320,Math.round(innerHeight*.45)),language:'en',convert_urls:false,entity_encoding:'raw',paste_data_images:false,
 valid_elements:'p,br,h2,h3,strong/b,em/i,a[href],ul,ol,li,blockquote',valid_children:'-li[p]',content_css:<?php echo wp_json_encode( 'https://fonts.googleapis.com/css2?family=Inter:wght@400;700&family=Noto+Naskh+Arabic:wght@400;700&display=swap' ); ?>,
 content_style:'body{font:18px/1.9 "Noto Naskh Arabic",serif;color:#141b2d;margin:14px;overflow-wrap:anywhere}body[lang=fr]{font:17px/1.65 Inter,sans-serif}h2{font-size:1.25em;line-height:1.4}p{margin:0 0 .9em}a{color:#0b3a8f}',
 setup:e=>{ed=e;
  const bt=(n,x,o)=>e.addButton(n,Object.assign({text:x,icon:false},o));
  bt('inter',T.inter,{cmd:'mceInter',onPostRender(){e.on('NodeChange',()=>this.active(e.formatter.match('h2')))}});e.addCommand('mceInter',()=>e.formatter.toggle('h2'));
  bt('gras',T.gras,{cmd:'Bold',onPostRender(){e.on('NodeChange',()=>this.active(e.formatter.match('bold')))}});
  bt('lien',T.lien,{onclick:lien,onPostRender(){e.on('NodeChange',()=>this.active(!!e.dom.getParent(e.selection.getNode(),'a')))}});
  bt("defaire",T.annuler,{cmd:'Undo'});
  e.on('init',()=>{vers(e);pret()})}});
else addEventListener('DOMContentLoaded',pret);
let marque=null;
function lien(){const a=ed.dom.getParent(ed.selection.getNode(),'a');$('lienaide').hidden=true;
 if(a){ed.execCommand('unlink');return}
 if(ed.selection.isCollapsed()){$('lienaide').hidden=false;return}
 marque=ed.selection.getBookmark(2,true);$('lienbar').hidden=false;$('lienurl').value='';$('lienurl').focus()}
const finLien=()=>{$('lienbar').hidden=true;ed.focus()};
const poseLien=()=>{let u=$('lienurl').value.trim();if(!u)return finLien();if(!/^https?:\/\//i.test(u))u='https://'+u.replace(/^[a-z]+:\/*/i,'');ed.focus();ed.selection.moveToBookmark(marque);ed.execCommand('mceInsertLink',false,{href:u});finLien()};
$('lienok').onclick=poseLien;$('liennon').onclick=finLien;$('lienurl').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();poseLien()}};
/* Langue de l'article : sens d'écriture et rubriques. */
const surLangue=()=>{f.querySelectorAll('.suit').forEach(x=>{x.dir=lang()==='ar'?'rtl':'ltr';x.lang=lang()});f.querySelectorAll('.rubrique').forEach(x=>x.hidden=x.dataset.l!==lang());if(ed&&ed.initialized)vers(ed)};
f.querySelectorAll('[name=langue]').forEach(x=>x.onchange=surLangue);
const titre=f.elements.titre,haut=()=>{titre.style.height='auto';titre.style.height=titre.scrollHeight+2+'px'};titre.oninput=haut;titre.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()};haut();document.fonts&&document.fonts.ready.then(haut);
/* Photos : réduites ici avant l'envoi, une par une, pour passer sous la limite du serveur et ménager le forfait. */
const poser=(id,src,leg)=>{const li=$('carte').content.firstElementChild.cloneNode(true);li.querySelector('[type=hidden]').value=id;li.querySelector('img').src=src;li.querySelector('textarea').value=leg||'';liste.append(li)};
liste.onclick=e=>{const li=e.target.closest('li');if(e.target.matches('.enlever'))li.remove();if(e.target.matches('.monter'))liste.prepend(li)};
const reduire=async g=>{const u=URL.createObjectURL(g);try{const i=new Image();i.src=u;await i.decode();const k=Math.min(1,2000/Math.max(i.naturalWidth,i.naturalHeight));if(k===1&&g.size<1.5e6)return g;const c=document.createElement('canvas');c.width=Math.round(i.naturalWidth*k);c.height=Math.round(i.naturalHeight*k);const x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(i,0,0,c.width,c.height);return await new Promise(r=>c.toBlob(r,'image/jpeg',.88))||g}finally{URL.revokeObjectURL(u)}};
const boutons=()=>{f.querySelectorAll('.envois button').forEach(b=>b.disabled=encours>0);$('depot').textContent=encours?T.envoi:T.plus};
$('fichiers').onchange=async e=>{const g=[...e.target.files];e.target.value='';$('photonon').hidden=true;encours++;boutons();
 for(const x of g)try{const b=await reduire(x),d=new FormData();d.append('_wpnonce',f.elements._wpnonce.value);d.append('image',b,b===x?x.name:x.name.replace(/\.\w+$/,'')+'.jpg');const r=await(await fetch(envoi,{method:'POST',body:d})).json();if(!r.success)throw 0;poser(r.data.id,r.data.src)}catch(_){$('photonon').hidden=false}
 encours--;boutons()};
/* Copie de secours sur l'appareil : une coupure ou une session expirée ne fait pas perdre le texte. */
const lire=()=>({langue:lang(),titre:titre.value,texte:ed&&ed.initialized?ed.getContent():$('texte').value,video:f.elements.video.value,rub:f.elements['rub_'+lang()].value,prof:f.elements.prof?f.elements.prof.value:'',photos:[...liste.children].map(x=>[x.querySelector('[type=hidden]').value,x.querySelector('img').getAttribute('src'),x.querySelector('textarea').value])});
function etat(){return JSON.stringify(lire())}
const garder=()=>{if(!depart||parti)return;const x=etat();try{if(x!==depart)localStorage.setItem(cle,x)}catch(_){}};
function secours(){let x=null;try{x=localStorage.getItem(cle)}catch(_){}
 if(x&&x!==depart&&!('rejoue' in f.dataset)){const s=document.querySelector('.secours');s.hidden=false;
  $('ignorer').onclick=()=>{localStorage.removeItem(cle);s.hidden=true;demarrer()};
  $('reprendre').onclick=()=>{const v=JSON.parse(x);f.elements.langue.value=v.langue;titre.value=v.titre;f.elements.video.value=v.video;f.elements['rub_'+v.langue].value=v.rub;if(f.elements.prof&&v.prof)f.elements.prof.value=v.prof;if(ed)ed.setContent(v.texte);else $('texte').value=v.texte;liste.replaceChildren();v.photos.forEach(p=>poser(...p));surLangue();haut();s.hidden=true;demarrer()};
 }else demarrer()}
let minuterie=0;function demarrer(){if(!minuterie)minuterie=setInterval(garder,2000)}
addEventListener('pagehide',()=>{if(minuterie)garder()});
f.addEventListener('submit',e=>{if(encours){e.preventDefault();return}if(ed)ed.save();demarrer();garder();parti=true;try{sessionStorage.lmaEnvoi=cle}catch(_){}});
addEventListener('pageshow',()=>{parti=false});
addEventListener('beforeunload',e=>{if(!parti&&depart&&etat()!==depart)e.preventDefault()});
}
</script>
	<?php
}

function lma_style() {
	?>
<style>
.onglets{margin-top:8px}.nb{display:inline-grid;place-items:center;min-width:26px;height:26px;padding:0 7px;border-radius:13px;background:var(--or);color:var(--encre);font:700 14px Inter,sans-serif}
.btn.grand{min-height:54px;padding:6px 28px;font-size:18px}.btn:disabled{opacity:.5;cursor:wait}
.groupe{margin-bottom:28px;display:grid;gap:8px}.miennes li:last-child{border:0}
.vignette{width:72px;height:54px;object-fit:cover;background:var(--fond);flex:none}
.miennes a.btn{text-decoration:none;min-height:44px;font-size:16px}.miennes a.btn.plein{color:#fff}
.etat{display:inline-block;font-weight:600;font-size:15px;color:var(--gris)}.etat.a-corriger{color:#a3241a}.etat.pending{color:#855400}.etat.publish,.etat.a-traduire{color:#855400}.etat.en-ligne{color:#14693a}
.article{gap:22px!important}.article h2{margin-bottom:-4px}textarea.gros{font:600 22px/1.5 var(--corps);overflow:hidden;resize:none}.article textarea.gros:lang(ar){font-family:"Noto Naskh Arabic",serif}
.article textarea:lang(fr),select:lang(fr){font-family:Inter,sans-serif}.article textarea:lang(ar),select:lang(ar){font-family:"Noto Naskh Arabic",serif}
.choix span{min-width:110px;font-size:17px}
.editeur{margin-top:6px}.editeur .mce-tinymce{border:1px solid #8b96ab!important;border-radius:4px;box-shadow:none!important;overflow:hidden}
.editeur .mce-toolbar .mce-btn{margin:2px}.editeur .mce-toolbar .mce-btn button{min-height:42px;padding:4px 14px}.editeur .mce-toolbar .mce-btn .mce-txt{font:600 16px/1.6 var(--corps);color:var(--marine)}
.editeur .mce-toolbar .mce-btn.mce-active{background:var(--marine)!important;border-color:var(--marine)!important}.editeur .mce-toolbar .mce-active .mce-txt{color:#fff!important}
.editeur .mce-panel{background:var(--fond)}
#lienbar{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}#lienbar input{flex:1 1 220px;margin:0;width:auto}#lienaide{margin:8px 0 0}
#photos{display:grid;gap:12px;margin-block:8px}#photos li{display:grid;grid-template-columns:150px minmax(0,1fr);gap:14px;padding:12px;background:var(--fond);align-items:start}
#photos img{width:150px;height:112px;object-fit:cover}#photos textarea{margin-top:0}#photos .une{display:none;color:var(--marine)}#photos li:first-child .une{display:block}#photos li:first-child .monter{display:none}
.lien{border:0;background:none;color:var(--marine);font:600 15px var(--corps);text-decoration:underline;min-height:44px;padding:0;margin-inline-end:20px;cursor:pointer}
.guide{margin-bottom:24px}.guide summary{cursor:pointer;font-weight:700;font-size:1.15rem;min-height:44px;display:flex;align-items:center;gap:10px}.guide summary::before{content:"▾";color:var(--bleu,#0b3a8f)}.guide:not([open]) summary::before{content:"▸"}[dir=rtl] .guide:not([open]) summary::before{content:"◂"}.guide video{display:block;width:100%;aspect-ratio:16/9;background:#141b2d;margin-top:12px}
.secours{background:#fff3d1;color:var(--encre);display:flex;flex-wrap:wrap;gap:10px;align-items:center;max-width:820px}
.remarques{max-width:820px;background:#fff3d1;padding:18px 22px;margin-bottom:24px;display:grid;gap:12px}.remarques h2{font-size:20px}.remarques p{font-size:1.05em}
.relecture{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,380px);gap:clamp(24px,4vw,56px);align-items:start}.relecture .cote{position:sticky;top:16px;gap:14px}.relecture .remarques{margin:0}
.retouche summary{cursor:pointer;display:inline-flex;align-items:center;min-height:44px;color:var(--marine);font-weight:600;text-decoration:underline}.retouche form{display:grid;gap:10px}.retouche textarea{margin:0;width:100%}
.papier{font-family:"Noto Naskh Arabic",serif;font-size:19px;line-height:1.95}.papier:lang(fr){font-family:Inter,sans-serif;font-size:17px;line-height:1.7}
.papier>h2{font-size:clamp(28px,3.4vw,40px)}.papier .rub{color:var(--marine);font-weight:600}.papier .qui{color:var(--gris);font-size:16px;margin-block:10px 20px}
.papier figure{margin:0 0 22px}.papier img{width:100%;height:auto}.papier figcaption{color:var(--gris);font-size:15px;padding-top:6px}
.corps{max-width:68ch;overflow-wrap:anywhere}.corps p{margin-bottom:1em;text-align:justify}.corps h2,.corps h3{font-size:1.3em;margin:1.3em 0 .5em}.corps ul{list-style:disc;padding-inline-start:24px;margin-bottom:1em}.corps ol{list-style:decimal;padding-inline-start:24px;margin-bottom:1em}.corps blockquote{margin:0 0 1em;padding-inline-start:20px;color:var(--gris)}
.pile{display:grid;gap:10px}.situation{display:flex;flex-wrap:wrap;gap:4px 16px;justify-content:space-between}
.complet{font-size:15px}
@media(max-width:900px){.relecture{grid-template-columns:minmax(0,1fr)}.relecture .cote{position:static}}
@media(max-width:640px){.titre .grand{width:100%}.fiche{padding:16px}#photos li{grid-template-columns:96px minmax(0,1fr)}#photos img{width:96px;height:96px}.envois .btn{flex:1 1 auto}.miennes li>div{flex:1 1 180px}.editeur .mce-toolbar .mce-btn button{padding:4px 9px}}
</style>
	<?php
}
