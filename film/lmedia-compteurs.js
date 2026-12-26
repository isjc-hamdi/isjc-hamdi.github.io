/* Compteurs de LMEDIA : compte la visite, puis affiche les lectures sous la signature d'un article et les chiffres sur les deux unes. */
(function () {
	var redaction = new URL('../../', document.currentScript.src), racine = new URL('../', redaction).pathname;
	var ar = document.documentElement.lang.indexOf('fr') !== 0, chemin = location.pathname.slice(racine.length);
	var une = chemin === '' || chemin === 'index.html' || chemin === 'ar.html';
	var n = chemin.indexOf('articles/') === 0 && new URLSearchParams(location.search).get('n');
	var page = n ? 'n:' + n : chemin, jour = new Date().toDateString(), cle = 'lmk:' + page, lu = true;
	try { lu = localStorage.getItem(cle) !== jour; } catch (e) {}
	var T = ar
		? { lectures: 'القراءات: ', titre: 'LMEDIA بالأرقام', visiteurs: 'زوار الموقع ابتداءً من 28 دجنبر 2026', etudiants: 'الطلبة المسجلون بالمنصة', documents: 'تنزيلات الدروس', lus: 'الأكثر قراءة هذا الأسبوع', cours: 'الدروس الأكثر تنزيلا' }
		: { lectures: 'Lectures : ', titre: 'LMEDIA en chiffres', visiteurs: 'visiteurs du site à partir du 28 décembre 2026', etudiants: 'étudiants inscrits sur la plateforme', documents: 'cours téléchargés', lus: 'Les plus lus cette semaine', cours: 'Les cours les plus téléchargés' };

	function el(nom, texte, classe, dans) {
		var e = document.createElement(nom);
		if (texte !== '') e.textContent = texte;
		if (classe) e.className = classe;
		if (dans) dans.appendChild(e);
		return e;
	}
	function nombre(x) { return Number(x).toLocaleString(ar ? 'ar-MA-u-nu-latn' : 'fr-FR'); }

	function lectures(x) {
		var h = document.querySelector('main h1, article h1, h1'), dates = document.querySelectorAll('main span, article span'), d = null;
		for (var i = 0; i < dates.length && !d; i++) if (/نُشر|نشر يوم|Publié le/.test(dates[i].textContent) && !dates[i].children.length) d = dates[i];
		if (d) d.appendChild(document.createTextNode(' · ' + T.lectures + nombre(x)));
		else if (h) h.insertAdjacentElement('afterend', el('p', T.lectures + nombre(x), 'lmk-l'));
	}
	function liste(titre, xs, dans) {
		var b = el('div', '', '', dans), o;
		el('h3', titre, 'h', b);
		o = el('ol', '', '', b);
		xs.forEach(function (x) {
			var li = el('li', '', '', o), a = el('a', x.titre, '', li);
			a.href = x.url; a.dir = 'auto';
			if (x.classes) el('span', x.classes, '', li).dir = 'ltr';
			el('small', nombre(x.n), '', li);
		});
	}
	function chiffres(r) {
		var main = document.querySelector('main'), s, g, l;
		if (!main || r.etudiants === undefined) return;
		document.head.appendChild(el('style', '.lmk{border-top:4px solid #F2A900;margin:40px 0;padding-top:20px}.lmk h2{margin:0 0 18px;font-size:26px;color:#0B3A8F}.lmk-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:0}.lmk-g div{display:flex;flex-direction:column-reverse;justify-content:flex-end}.lmk-g dd{margin:0;font:700 clamp(32px,5vw,54px)/1.1 Inter,sans-serif;color:#0B3A8F}.lmk-g dt{color:#4A5468;font-size:16px;line-height:1.5}.lmk-d{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:28px 48px;margin-top:28px}.lmk h3{margin:0 0 4px;font-size:18px}.lmk ol{list-style:none;margin:0;padding:0}.lmk li{display:flex;gap:16px;justify-content:space-between;align-items:baseline;padding:10px 0;border-bottom:1px solid #DDE3EE}.lmk li a{color:#141B2D;font-weight:600;line-height:1.6;text-decoration:none}.lmk li a:hover{color:#0B3A8F;text-decoration:underline}.lmk li a{flex:1}.lmk li span{flex:none;border:1px solid #0B3A8F;border-radius:3px;padding:0 8px;font:600 13px/1.7 Inter,sans-serif;color:#0B3A8F}.lmk li small{flex:none;min-width:28px;text-align:end;font:600 14px Inter,sans-serif;color:#0B3A8F}'));
		s = el('section', '', 'lmk', main);
		el('h2', T.titre, 'h', s).id = 'lmk-t';
		s.setAttribute('aria-labelledby', 'lmk-t');
		g = el('dl', '', 'lmk-g', s);
		['visiteurs', 'etudiants', 'documents'].forEach(function (c) {
			if (!r[c]) return;
			var d = el('div', '', '', g);
			el('dt', T[c], '', d); el('dd', nombre(r[c]), '', d);
		});
		if (r.lus.length || r.cours.length) {
			l = el('div', '', 'lmk-d', s);
			if (r.lus.length) liste(T.lus, r.lus, l);
			if (r.cours.length) liste(T.cours, r.cours, l);
		}
	}

	fetch(redaction.href + '?compteur=1', { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ page: page, l: ar ? 'ar' : 'fr', lu: lu ? 1 : 0, une: une ? 1 : 0, cookies: navigator.cookieEnabled ? 1 : 0 }) })
		.then(function (r) { return r.ok ? r.json() : {}; })
		.then(function (r) {
			if (r.compte && lu) try { localStorage.setItem(cle, jour); } catch (e) {}
			if (r.lectures) lectures(r.lectures);
			if (une) chiffres(r);
		}).catch(function () {});
})();
