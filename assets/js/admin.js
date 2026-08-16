(function () {
	'use strict';

	function initMetaBox() {
		var box = document.querySelector('.m7tawafaq-meta-box');
		if (!box) return;
		var list = box.querySelector('.m7tawafaq-items');
		var addButton = box.querySelector('.m7tawafaq-add-item');
		var template = document.getElementById('m7tawafaq-item-template');
		var limitMessage = box.querySelector('.m7tawafaq-limit-message');
		var incompleteMessage = box.querySelector('.m7tawafaq-incomplete-message');
		var duplicateMessage = box.querySelector('.m7tawafaq-duplicate-message');
		var unsavedMessage = box.querySelector('.m7tawafaq-unsaved-message');
		var counter = box.querySelector('.m7tawafaq-question-counter');
		var modeButtons = box.querySelectorAll('.m7tawafaq-mode-button');
		var manualPanel = box.querySelector('#m7tawafaq-manual-entry');
		var bulkPanel = box.querySelector('#m7tawafaq-bulk-entry');
		var bulkInput = box.querySelector('.m7tawafaq-bulk-input');
		var bulkCreate = box.querySelector('.m7tawafaq-create-bulk');
		var bulkResult = box.querySelector('.m7tawafaq-bulk-result');
		var maxItems = window.m7tawafaqAdmin ? parseInt(m7tawafaqAdmin.maxItems, 10) || 10 : 10;
		var dragged = null;
		var dirty = false;
		var submitting = false;

		function markDirty() {
			dirty = true;
			if (unsavedMessage) unsavedMessage.hidden = false;
		}
		function countItems() { return list.querySelectorAll('.m7tawafaq-item').length; }
		function updateCounter() {
			if (!counter) return;
			var format = window.m7tawafaqAdmin && m7tawafaqAdmin.counterText ? m7tawafaqAdmin.counterText : '%1$d of %2$d questions';
			counter.textContent = format.replace('%1$d', countItems()).replace('%2$d', maxItems);
		}
		function refreshTitles() {
			Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item, index) {
				var title = item.querySelector('.m7tawafaq-item-title');
				if (title) title.textContent = (window.m7tawafaqAdmin ? m7tawafaqAdmin.itemLabel : 'FAQ item') + ' ' + (index + 1);
				var up = item.querySelector('.m7tawafaq-move-up');
				var down = item.querySelector('.m7tawafaq-move-down');
				if (up) up.disabled = index === 0;
				if (down) down.disabled = index === countItems() - 1;
			});
			updateCounter(); checkIncomplete(); checkDuplicates();
		}
		function setCollapsed(item, collapsed) {
			var body = item.querySelector('.m7tawafaq-item-body'); var toggle = item.querySelector('.m7tawafaq-toggle-item');
			if (!body || !toggle) return;
			body.hidden = collapsed; toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
			toggle.textContent = collapsed ? (m7tawafaqAdmin.expandLabel || 'Expand') : (m7tawafaqAdmin.collapseLabel || 'Collapse');
			item.classList.toggle('is-collapsed', collapsed);
		}
		function showLimit() { if (limitMessage) { limitMessage.hidden = false; limitMessage.textContent = window.m7tawafaqAdmin ? m7tawafaqAdmin.maxMessage : 'The maximum allowed is 10 questions per post.'; } }
		function hasData(item) { return item.querySelector('input').value.trim() !== '' || item.querySelector('textarea').value.trim() !== ''; }
		function checkIncomplete() {
			var incomplete = false;
			Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) {
				var q = item.querySelector('input').value.trim(); var a = item.querySelector('textarea').value.trim(); var bad = (q !== '' && a === '') || (q === '' && a !== '');
				item.classList.toggle('has-incomplete-fields', bad); if (bad) incomplete = true;
			});
			if (incompleteMessage) { incompleteMessage.hidden = !incomplete; incompleteMessage.textContent = incomplete && window.m7tawafaqAdmin ? m7tawafaqAdmin.incompleteText : ''; }
			return incomplete;
		}
		function normalizeQuestion(value) { return value.trim().replace(/\s+/g, ' ').toLocaleLowerCase(); }
		function checkDuplicates() {
			var seen = {}; var duplicate = false;
			Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) {
				var key = normalizeQuestion(item.querySelector('input').value); var repeated = key !== '' && Object.prototype.hasOwnProperty.call(seen, key);
				item.classList.toggle('has-duplicate-question', repeated); if (repeated) duplicate = true; if (key !== '' && !repeated) seen[key] = true;
			});
			if (duplicateMessage) { duplicateMessage.hidden = !duplicate; duplicateMessage.textContent = duplicate && window.m7tawafaqAdmin ? m7tawafaqAdmin.duplicateText : ''; }
			return duplicate;
		}
		function setEntryMode(mode) {
			var isBulk = mode === 'bulk';
			if (manualPanel) manualPanel.hidden = isBulk;
			if (bulkPanel) bulkPanel.hidden = !isBulk;
			Array.prototype.forEach.call(modeButtons, function (button) {
				var active = button.getAttribute('data-m7tawafaq-mode') === mode;
				button.classList.toggle('is-active', active);
				button.classList.toggle('button-primary', active);
				button.setAttribute('aria-selected', active ? 'true' : 'false');
			});
		}
		function showBulkResult(message, type) {
			if (!bulkResult) return;
			bulkResult.hidden = false;
			bulkResult.textContent = message;
			bulkResult.classList.remove('notice-success', 'notice-warning', 'notice-error');
			bulkResult.classList.add('notice-' + (type || 'success'));
		}
		function createBulkItems() {
			if (!bulkInput) return;
			var lines = bulkInput.value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(function (line) { return line !== ''; });
			if (lines.length < 2) { showBulkResult((window.m7tawafaqAdmin && m7tawafaqAdmin.bulkEmptyText) || 'Enter at least one question and one answer.', 'warning'); return; }
			if (lines.length % 2 !== 0) { showBulkResult((window.m7tawafaqAdmin && m7tawafaqAdmin.bulkOddText) || 'There is a question without an answer at the end. Add its answer, then try again.', 'warning'); return; }
			var pairs = [];
			for (var i = 0; i < lines.length; i += 2) pairs.push({ question: lines[i], answer: lines[i + 1] });
			var available = Math.max(0, maxItems - countItems());
			if (available === 0) { showLimit(); return; }
			var toCreate = pairs.slice(0, available);
			toCreate.forEach(function (pair) {
				var item = createItem(null, false);
				if (!item) return;
				item.querySelector('input').value = pair.question;
				item.querySelector('textarea').value = pair.answer;
			});
			refreshTitles(); checkIncomplete(); checkDuplicates(); markDirty();
			bulkInput.value = '';
			var created = toCreate.length;
			var skipped = pairs.length - created;
			if (skipped > 0) {
				var partial = (window.m7tawafaqAdmin && m7tawafaqAdmin.bulkPartialText) || '%1$d FAQ items were created. %2$d could not be added because the post limit is %3$d.';
				showBulkResult(partial.replace('%1$d', created).replace('%2$d', skipped).replace('%3$d', maxItems), 'warning');
			} else {
				var createdText = (window.m7tawafaqAdmin && m7tawafaqAdmin.bulkCreatedText) || '%d FAQ items created.';
				showBulkResult(createdText.replace('%d', created), 'success');
			}
			setEntryMode('manual');
		}

		function createItem(copyFrom, atTop) {
			if (countItems() >= maxItems) { showLimit(); return null; }
			if (limitMessage) limitMessage.hidden = true;
			var index = parseInt(box.getAttribute('data-next-index'), 10) || 0;
			var holder = document.createElement('div'); holder.innerHTML = template.innerHTML.replace(/\{\{INDEX\}\}/g, index).trim();
			var item = holder.firstElementChild;
			if (copyFrom) { item.querySelector('input').value = copyFrom.querySelector('input').value; item.querySelector('textarea').value = copyFrom.querySelector('textarea').value; }
			if (atTop && list.firstChild) list.insertBefore(item, list.firstChild); else list.appendChild(item);
			box.setAttribute('data-next-index', String(index + 1)); bindItem(item); refreshTitles(); markDirty();
			return item;
		}
		function moveItem(item, direction) {
			if (direction < 0 && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
			if (direction > 0 && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
			refreshTitles(); markDirty();
		}
		function bindItem(item) {
			item.querySelector('.m7tawafaq-remove-item').addEventListener('click', function () {
				if (hasData(item) && !window.confirm((window.m7tawafaqAdmin && m7tawafaqAdmin.deleteConfirm) || 'Delete this question and answer?')) return;
				item.remove(); if (limitMessage) limitMessage.hidden = true; refreshTitles(); markDirty();
			});
			item.querySelector('.m7tawafaq-copy-item').addEventListener('click', function (event) {
				var copy = createItem(item, false);
				if (copy) { var button = event.currentTarget, old = button.textContent; button.textContent = m7tawafaqAdmin.copiedLabel || 'Copied'; window.setTimeout(function () { button.textContent = old; }, 900); var field = copy.querySelector('input'); field.focus(); field.select(); }
			});
			item.querySelector('.m7tawafaq-toggle-item').addEventListener('click', function () { setCollapsed(item, !item.querySelector('.m7tawafaq-item-body').hidden); });
			item.querySelector('.m7tawafaq-move-up').addEventListener('click', function () { moveItem(item, -1); });
			item.querySelector('.m7tawafaq-move-down').addEventListener('click', function () { moveItem(item, 1); });
			item.querySelector('input').addEventListener('input', function () { checkIncomplete(); checkDuplicates(); markDirty(); });
			item.querySelector('textarea').addEventListener('input', function () { checkIncomplete(); markDirty(); });
			item.addEventListener('dragstart', function () { dragged = item; item.classList.add('is-dragging'); });
			item.addEventListener('dragend', function () { item.classList.remove('is-dragging'); dragged = null; refreshTitles(); markDirty(); });
			item.addEventListener('dragover', function (event) { event.preventDefault(); if (!dragged || dragged === item) return; var rect = item.getBoundingClientRect(); list.insertBefore(dragged, event.clientY > rect.top + rect.height / 2 ? item.nextSibling : item); });
		}
		Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), bindItem);
		Array.prototype.forEach.call(modeButtons, function (button) { button.addEventListener('click', function () { setEntryMode(button.getAttribute('data-m7tawafaq-mode') || 'manual'); }); });
		if (bulkCreate) bulkCreate.addEventListener('click', createBulkItems);
		addButton.addEventListener('click', function () { var item = createItem(null, false); if (item) item.querySelector('input').focus(); });
		box.querySelector('.m7tawafaq-expand-all').addEventListener('click', function () { Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) { setCollapsed(item, false); }); });
		box.querySelector('.m7tawafaq-collapse-all').addEventListener('click', function () { Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) { setCollapsed(item, true); }); });
		Array.prototype.forEach.call(box.querySelectorAll('.m7tawafaq-post-overrides input, .m7tawafaq-post-overrides select'), function (control) { control.addEventListener('change', markDirty); control.addEventListener('input', markDirty); });
		var postForm = document.getElementById('post'); if (postForm) postForm.addEventListener('submit', function () { submitting = true; dirty = false; });
		if (window.wp && wp.data && wp.data.subscribe && wp.data.select('core/editor')) {
			var wasSaving = false;
			wp.data.subscribe(function () { var editor = wp.data.select('core/editor'); if (!editor) return; var saving = editor.isSavingPost(); if (saving && !wasSaving) { submitting = true; dirty = false; } if (!saving && wasSaving) submitting = false; wasSaving = saving; });
		}
		window.addEventListener('beforeunload', function (event) { if (!dirty || submitting) return; event.preventDefault(); event.returnValue = (window.m7tawafaqAdmin && m7tawafaqAdmin.leaveConfirm) || ''; return event.returnValue; });
		refreshTitles();
	}

	function initShortcodeCopy() {
		var button = document.querySelector('.m7tawafaq-copy-shortcode'); if (!button) return;
		button.addEventListener('click', function () {
			var target = document.getElementById(button.getAttribute('data-copy-target')); var status = document.querySelector('.m7tawafaq-copy-status'); if (!target) return; var text = target.textContent;
			var done = function (ok) { if (status) status.textContent = ok ? ((window.m7tawafaqSettings && m7tawafaqSettings.copied) || 'Shortcode copied.') : ((window.m7tawafaqSettings && m7tawafaqSettings.copyFailed) || 'Could not copy the shortcode.'); };
			if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); }); else { var area = document.createElement('textarea'); area.value = text; area.setAttribute('readonly', ''); area.style.position = 'fixed'; area.style.opacity = '0'; document.body.appendChild(area); area.select(); try { done(document.execCommand('copy')); } catch (e) { done(false); } document.body.removeChild(area); }
		});
	}

	function initPreview() {
		var root = document.querySelector('[data-preview-root]'); if (!root) return;
		var title = document.querySelector('[data-preview-title]'); var style = document.querySelector('[data-preview-style]'); var state = document.querySelector('[data-preview-state]'); var icon = document.querySelector('[data-preview-icon]'); var animation = document.querySelector('[data-preview-animation]'); var numbering = document.querySelector('[data-preview-numbering]'); var custom = document.querySelector('[data-preview-custom-colors]'); var button = root.querySelector('[data-preview-question]'); var answer = root.querySelector('[data-preview-answer]');
		function update() {
			root.className = 'm7tawafaq-preview m7tawafaq-style-' + style.value + ' m7tawafaq-icon-' + icon.value + ' m7tawafaq-animation-' + animation.value + (numbering.checked ? ' m7tawafaq-numbered' : '');
			root.querySelector('[data-preview-heading]').textContent = title.value || '';
			var open = state.value === 'first_open'; button.setAttribute('aria-expanded', open ? 'true' : 'false'); answer.hidden = !open;
			root.style.removeProperty('--preview-question'); root.style.removeProperty('--preview-bg'); root.style.removeProperty('--preview-border'); root.style.removeProperty('--preview-icon');
			var sizes = {small:'.92rem', medium:'1.05rem', large:'1.18rem'}; var titleSizes = {small:'1.25rem', medium:'1.55rem', large:'1.9rem'}; var gaps = {tight:'.4rem', normal:'.75rem', wide:'1.15rem'}; var borders = {none:'0', thin:'1px', medium:'2px', thick:'3px'};
			var titleSize = document.querySelector('[data-preview-size="title"]'); var questionSize = document.querySelector('[data-preview-size="question"]'); var answerSize = document.querySelector('[data-preview-size="answer"]'); var spacing = document.querySelector('[data-preview-spacing]'); var borderWidth = document.querySelector('[data-preview-border-width]');
			root.style.setProperty('--preview-title-size', titleSizes[titleSize.value] || '20px'); root.style.setProperty('--preview-question-size', sizes[questionSize.value] || 'inherit'); root.style.setProperty('--preview-answer-size', sizes[answerSize.value] || 'inherit'); root.style.setProperty('--preview-gap', gaps[spacing.value] || '.75rem'); root.style.setProperty('--preview-border-width', borders[borderWidth.value] || '1px');
			if (custom.checked) {
				root.style.setProperty('--preview-question', document.querySelector('[data-preview-color="question"]').value);
				root.style.setProperty('--preview-bg', document.querySelector('[data-preview-color="background"]').value);
				root.style.setProperty('--preview-border', document.querySelector('[data-preview-color="border"]').value);
				root.style.setProperty('--preview-icon', document.querySelector('[data-preview-color="icon"]').value);
			}
		}
		Array.prototype.forEach.call(document.querySelectorAll('[data-preview-title],[data-preview-style],[data-preview-state],[data-preview-icon],[data-preview-animation],[data-preview-numbering],[data-preview-custom-colors],[data-preview-color],[data-preview-size],[data-preview-spacing],[data-preview-border-width]'), function (control) { control.addEventListener('input', update); control.addEventListener('change', update); });
		button.addEventListener('click', function () { var open = button.getAttribute('aria-expanded') !== 'true'; button.setAttribute('aria-expanded', open ? 'true' : 'false'); answer.hidden = !open; });
		update();
	}

	function init() { initMetaBox(); initShortcodeCopy(); initPreview(); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
}());
