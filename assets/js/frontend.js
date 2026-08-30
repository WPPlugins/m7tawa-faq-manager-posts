(function () {
	'use strict';
	function duration(section) { if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return 0; if (section.classList.contains('m7tawafaq-animation-fast')) return 120; if (section.classList.contains('m7tawafaq-animation-smooth')) return 240; return 0; }
	function setState(section, button, expanded) {
		var panel = document.getElementById(button.getAttribute('aria-controls')); if (!panel) return; var ms = duration(section);
		button.setAttribute('aria-expanded', expanded ? 'true' : 'false'); panel.setAttribute('aria-hidden', expanded ? 'false' : 'true');
		if (!ms) { if (expanded) panel.removeAttribute('hidden'); else panel.setAttribute('hidden', 'hidden'); return; }
		panel.style.overflow = 'hidden'; panel.style.transition = 'height ' + ms + 'ms ease, opacity ' + ms + 'ms ease';
		if (expanded) { panel.removeAttribute('hidden'); panel.style.height = '0px'; panel.style.opacity = '0'; panel.offsetHeight; panel.style.height = panel.scrollHeight + 'px'; panel.style.opacity = '1'; window.setTimeout(function(){ panel.style.height=''; panel.style.opacity=''; panel.style.overflow=''; panel.style.transition=''; }, ms); }
		else { panel.style.height = panel.scrollHeight + 'px'; panel.style.opacity='1'; panel.offsetHeight; panel.style.height='0px'; panel.style.opacity='0'; window.setTimeout(function(){ panel.setAttribute('hidden','hidden'); panel.style.height=''; panel.style.opacity=''; panel.style.overflow=''; panel.style.transition=''; }, ms); }
	}
	function toggleQuestion(section, button) { var expand = button.getAttribute('aria-expanded') !== 'true'; if (expand && section.getAttribute('data-accordion-mode') === 'single') Array.prototype.forEach.call(section.querySelectorAll('.m7tawafaq-question[aria-expanded="true"]'), function(other){ if(other!==button) setState(section, other, false); }); setState(section, button, expand); }
	function parseBackground(color) {
		var match = String(color || '').match(/rgba?\\(\\s*(\\d+(?:\\.\\d+)?)\\s*[, ]\\s*(\\d+(?:\\.\\d+)?)\\s*[, ]\\s*(\\d+(?:\\.\\d+)?)(?:\\s*[,/]\\s*(\\d*(?:\\.\\d+)?))?\\s*\\)/i);
		if (!match) return null;
		return { r: parseFloat(match[1]), g: parseFloat(match[2]), b: parseFloat(match[3]), a: typeof match[4] === 'undefined' || match[4] === '' ? 1 : parseFloat(match[4]) };
	}
	function surroundingBackground(section) {
		var node = section.parentElement;
		while (node && node !== document.documentElement) {
			var rgba = parseBackground(window.getComputedStyle(node).backgroundColor);
			if (rgba && rgba.a > 0.05) return rgba;
			node = node.parentElement;
		}
		var body = document.body ? parseBackground(window.getComputedStyle(document.body).backgroundColor) : null;
		if (body && body.a > 0.05) return body;
		return parseBackground(window.getComputedStyle(document.documentElement).backgroundColor);
	}
	function isDarkBackground(rgba) {
		if (!rgba) return false;
		var r = rgba.r / 255, g = rgba.g / 255, b = rgba.b / 255;
		function linear(v){ return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }
		var luminance = 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b);
		return luminance < 0.22;
	}
	function syncTheme(section) {
		if (section.getAttribute('data-custom-colors') === '1') { section.classList.remove('m7tawafaq-theme-dark'); return; }
		section.classList.toggle('m7tawafaq-theme-dark', isDarkBackground(surroundingBackground(section)));
	}
	function initFAQ(section) {
		if (section.getAttribute('data-m7tawafaq-initialized') === 'true') { syncTheme(section); return; }
		section.setAttribute('data-m7tawafaq-initialized','true'); syncTheme(section);
		Array.prototype.forEach.call(section.querySelectorAll('.m7tawafaq-question'), function(button){ var panel=document.getElementById(button.getAttribute('aria-controls')); if(panel) panel.setAttribute('aria-hidden',button.getAttribute('aria-expanded')==='true'?'false':'true'); button.addEventListener('click',function(event){event.preventDefault();toggleQuestion(section,button);}); });
	}
	function syncAllThemes(){ Array.prototype.forEach.call(document.querySelectorAll('.m7tawafaq-faq'), syncTheme); }
	function init(){
		Array.prototype.forEach.call(document.querySelectorAll('.m7tawafaq-faq'),initFAQ);
		if (window.MutationObserver && document.documentElement) {
			var observer = new MutationObserver(function(){ window.requestAnimationFrame(syncAllThemes); });
			observer.observe(document.documentElement,{attributes:true,attributeFilter:['class','style','data-theme','data-mode','data-color-scheme','data-scheme']});
			if(document.body) observer.observe(document.body,{attributes:true,attributeFilter:['class','style','data-theme','data-mode','data-color-scheme','data-scheme']});
		}
		window.addEventListener('resize',syncAllThemes,{passive:true});
	}
	if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
}());
