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
	function initFAQ(section) { if (section.getAttribute('data-m7tawafaq-initialized') === 'true') return; section.setAttribute('data-m7tawafaq-initialized','true'); Array.prototype.forEach.call(section.querySelectorAll('.m7tawafaq-question'), function(button){ var panel=document.getElementById(button.getAttribute('aria-controls')); if(panel) panel.setAttribute('aria-hidden',button.getAttribute('aria-expanded')==='true'?'false':'true'); button.addEventListener('click',function(event){event.preventDefault();toggleQuestion(section,button);}); }); }
	function init(){Array.prototype.forEach.call(document.querySelectorAll('.m7tawafaq-faq'),initFAQ);} if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
}());
