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
		var aiGenerate = box.querySelector('.m7tawafaq-generate-ai');
		var aiCount = box.querySelector('.m7tawafaq-ai-count');
		var aiResult = box.querySelector('.m7tawafaq-ai-result');
		var aiSpinner = box.querySelector('.m7tawafaq-ai-spinner');
		var createModeInputs = box.querySelectorAll('input[name="m7tawafaq_bulk_create_mode_ui"]');
		var bulkGeneratedByAI = false;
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
			updateCounter(); checkIncomplete(); checkDuplicates(); updateAIAvailability();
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
		function getCreateMode() {
			var checked = box.querySelector('input[name="m7tawafaq_bulk_create_mode_ui"]:checked');
			return checked && checked.value === 'replace' ? 'replace' : 'add';
		}
		function markAIGenerated(item) {
			if (!item || item.querySelector('.m7tawafaq-ai-item-badge')) return;
			var head = item.querySelector('.m7tawafaq-item-head');
			var title = item.querySelector('.m7tawafaq-item-title');
			if (!head || !title) return;
			var badge = document.createElement('span');
			badge.className = 'm7tawafaq-ai-item-badge';
			badge.textContent = (window.m7tawafaqAdmin && m7tawafaqAdmin.aiBadge) || 'AI generated';
			title.insertAdjacentElement('afterend', badge);
			item.classList.add('is-ai-generated');
		}
		function createBulkItems() {
			if (!bulkInput) return;
			var lines = bulkInput.value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(function (line) { return line !== ''; });
			if (lines.length < 2) { showBulkResult((window.m7tawafaqAdmin && m7tawafaqAdmin.bulkEmptyText) || 'Enter at least one question and one answer.', 'warning'); return; }
			if (lines.length % 2 !== 0) { showBulkResult((window.m7tawafaqAdmin && m7tawafaqAdmin.bulkOddText) || 'There is a question without an answer at the end. Add its answer, then try again.', 'warning'); return; }
			var pairs = [];
			for (var i = 0; i < lines.length; i += 2) pairs.push({ question: lines[i], answer: lines[i + 1] });
			var createMode = getCreateMode();
			if (createMode === 'replace' && countItems() > 0) {
				if (!window.confirm((window.m7tawafaqAdmin && m7tawafaqAdmin.replaceConfirm) || 'This will replace the current FAQ items with the reviewed items in Bulk Entry. Continue?')) return;
				while (list.firstChild) list.removeChild(list.firstChild);
			}
			var available = createMode === 'replace' ? maxItems : Math.max(0, maxItems - countItems());
			if (available === 0) { showLimit(); return; }
			var toCreate = pairs.slice(0, available);
			toCreate.forEach(function (pair) {
				var item = createItem(null, false);
				if (!item) return;
				item.querySelector('input').value = pair.question;
				item.querySelector('textarea').value = pair.answer;
				if (bulkGeneratedByAI) markAIGenerated(item);
			});
			refreshTitles(); checkIncomplete(); checkDuplicates(); markDirty();
			bulkInput.value = '';
			bulkGeneratedByAI = false;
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
			if (copyFrom) { item.querySelector('input').value = copyFrom.querySelector('input').value; item.querySelector('textarea').value = copyFrom.querySelector('textarea').value; var sourceHidden = copyFrom.querySelector('.m7tawafaq-item-visibility input'); var targetHidden = item.querySelector('.m7tawafaq-item-visibility input'); if (sourceHidden && targetHidden) targetHidden.checked = sourceHidden.checked; }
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
			var visibility = item.querySelector('.m7tawafaq-item-visibility input');
			if (visibility) visibility.addEventListener('change', markDirty);
			Array.prototype.forEach.call(item.querySelectorAll('.m7tawafaq-ai-item-action'), function (button) {
				button.addEventListener('click', function () { refineItemWithAI(item, button); });
			});
			item.addEventListener('dragstart', function () { dragged = item; item.classList.add('is-dragging'); });
			item.addEventListener('dragend', function () { item.classList.remove('is-dragging'); dragged = null; refreshTitles(); markDirty(); });
			item.addEventListener('dragover', function (event) { event.preventDefault(); if (!dragged || dragged === item) return; var rect = item.getBoundingClientRect(); list.insertBefore(dragged, event.clientY > rect.top + rect.height / 2 ? item.nextSibling : item); });
		}

		function refineItemWithAI(item, button) {
			if (!window.m7tawafaqAdmin || !item || !button) return;
			var questionField = item.querySelector('input[type="text"]');
			var answerField = item.querySelector('textarea');
			var status = item.querySelector('.m7tawafaq-item-ai-status');
			var spinner = item.querySelector('.m7tawafaq-item-ai-spinner');
			if (!questionField || !answerField || !questionField.value.trim() || !answerField.value.trim()) {
				if (status) status.textContent = m7tawafaqAdmin.aiCompleteItem || 'Complete the question and answer first.';
				return;
			}
			var postField = document.getElementById('post_ID');
			var postData = getEditedPostData();
			var task = button.getAttribute('data-m7tawafaq-ai-task') || 'improve_answer';
			var data = new FormData();
			data.append('action', 'm7tawafaq_refine_ai_faq_item');
			data.append('nonce', m7tawafaqAdmin.aiNonce || '');
			data.append('post_id', postField ? postField.value : '0');
			data.append('task', task);
			data.append('title', postData.title || '');
			data.append('content', postData.content || '');
			data.append('question', questionField.value);
			data.append('answer', answerField.value);
			var buttons = item.querySelectorAll('.m7tawafaq-ai-item-action');
			Array.prototype.forEach.call(buttons, function (control) { control.disabled = true; });
			if (spinner) spinner.classList.add('is-active');
			if (status) status.textContent = m7tawafaqAdmin.aiItemWorking || 'Working…';
			fetch(m7tawafaqAdmin.ajaxUrl || window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: data })
				.then(function (response) { return response.json(); })
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) throw new Error(payload && payload.data && payload.data.message ? payload.data.message : (m7tawafaqAdmin.aiItemError || 'Could not update this FAQ item.'));
					if (task === 'improve_answer') answerField.value = payload.data.answer || answerField.value;
					else { questionField.value = payload.data.question || questionField.value; answerField.value = payload.data.answer || answerField.value; }
					item.classList.add('is-ai-generated');
					if (status) status.textContent = task === 'improve_answer' ? (m7tawafaqAdmin.aiItemImproved || 'Answer improved. Review it before updating the post.') : (m7tawafaqAdmin.aiItemRegenerated || 'Question and answer regenerated. Review them before updating the post.');
					checkIncomplete(); checkDuplicates(); markDirty();
				})
				.catch(function (error) { if (status) status.textContent = error.message || m7tawafaqAdmin.aiItemError || 'Could not update this FAQ item. Your existing text was kept.'; })
				.finally(function () { Array.prototype.forEach.call(buttons, function (control) { control.disabled = false; }); if (spinner) spinner.classList.remove('is-active'); });
		}

		function getEditedPostData() {
			var title = '';
			var content = '';
			if (window.wp && wp.data && wp.data.select && wp.data.select('core/editor')) {
				var editor = wp.data.select('core/editor');
				if (editor && editor.getEditedPostAttribute) {
					title = editor.getEditedPostAttribute('title') || '';
					content = editor.getEditedPostContent ? editor.getEditedPostContent() : (editor.getEditedPostAttribute('content') || '');
				}
			}
			if (!title) {
				var titleField = document.getElementById('title');
				if (titleField) title = titleField.value || '';
			}
			if (!content) {
				if (window.tinymce && tinymce.get && tinymce.get('content') && !tinymce.get('content').isHidden()) content = tinymce.get('content').getContent();
				else { var contentField = document.getElementById('content'); if (contentField) content = contentField.value || ''; }
			}
			return { title: title, content: content };
		}
		function getCurrentFaqs() {
			var items = [];
			Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) {
				var q = item.querySelector('input').value.trim();
				var a = item.querySelector('textarea').value.trim();
				if (q !== '') items.push({ question: q, answer: a });
			});
			return items;
		}
		function updateAIAvailability() {
			if (!aiGenerate || !aiCount) return;
			var available = getCreateMode() === 'replace' ? maxItems : Math.max(0, maxItems - countItems());
			aiGenerate.disabled = available < 1;
			Array.prototype.forEach.call(aiCount.options, function (option) { option.disabled = parseInt(option.value, 10) > available; });
			if (available > 0 && parseInt(aiCount.value, 10) > available) aiCount.value = String(available);
		}
		function showAIResult(message, type) {
			if (!aiResult) return;
			aiResult.textContent = message || '';
			aiResult.className = 'm7tawafaq-ai-result' + (type ? ' is-' + type : '');
		}
		function generateWithAI() {
			if (!aiGenerate || !bulkInput || !window.m7tawafaqAdmin) return;
			var createMode = getCreateMode();
			var available = createMode === 'replace' ? maxItems : Math.max(0, maxItems - countItems());
			if (available < 1) { showAIResult(m7tawafaqAdmin.aiNoSlots || 'No available FAQ slots.', 'warning'); return; }
			var postData = getEditedPostData();
			var postIdField = document.getElementById('post_ID');
			var postId = postIdField ? postIdField.value : '0';
			var count = aiCount ? Math.min(parseInt(aiCount.value, 10) || 1, available) : Math.min(5, available);
			var data = new FormData();
			data.append('action', 'm7tawafaq_generate_ai_faq');
			data.append('nonce', m7tawafaqAdmin.aiNonce || '');
			data.append('post_id', postId);
			data.append('count', String(count));
			data.append('create_mode', createMode);
			data.append('title', postData.title || '');
			data.append('content', postData.content || '');
			data.append('existing', JSON.stringify(getCurrentFaqs()));
			aiGenerate.disabled = true;
			if (aiSpinner) aiSpinner.classList.add('is-active');
			showAIResult(m7tawafaqAdmin.aiGenerating || 'Generating…', 'info');
			fetch(m7tawafaqAdmin.ajaxUrl || window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: data })
				.then(function (response) { return response.json(); })
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) throw new Error(payload && payload.data && payload.data.message ? payload.data.message : (m7tawafaqAdmin.aiError || 'Could not generate FAQ suggestions.'));
					var generated = payload.data.text || '';
					if (!generated) throw new Error(m7tawafaqAdmin.aiError || 'Could not generate FAQ suggestions.');
					var hadExistingBulk = bulkInput.value.trim() !== '';
					if (m7tawafaqAdmin.aiProtectBulk && hadExistingBulk) bulkInput.value = bulkInput.value.replace(/\s+$/, '') + '\n\n' + generated;
					else bulkInput.value = generated;
					bulkGeneratedByAI = !hadExistingBulk || !m7tawafaqAdmin.aiProtectBulk;
					bulkInput.dispatchEvent(new Event('input', { bubbles: true }));
					setEntryMode('bulk');
					var generatedCount = parseInt(payload.data.count, 10) || 0;
					var requestedCount = parseInt(payload.data.requested_count, 10) || count;
					if (generatedCount < requestedCount) {
						var partialText = m7tawafaqAdmin.aiGeneratedCount || 'Generated %1$d of %2$d requested questions. Review the result before creating FAQ items.';
						showAIResult(partialText.replace('%1$d', generatedCount).replace('%2$d', requestedCount), 'warning');
					} else {
						var exactText = m7tawafaqAdmin.aiGeneratedExact || 'Generated %d questions. Review them in Bulk Entry before creating FAQ items.';
						showAIResult(exactText.replace('%d', generatedCount), 'success');
					}
					bulkInput.focus();
				})
				.catch(function (error) { showAIResult(error.message || m7tawafaqAdmin.aiError || 'Could not generate FAQ suggestions.', 'error'); })
				.finally(function () { if (aiSpinner) aiSpinner.classList.remove('is-active'); updateAIAvailability(); });
		}

		Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), bindItem);
		Array.prototype.forEach.call(modeButtons, function (button) { button.addEventListener('click', function () { setEntryMode(button.getAttribute('data-m7tawafaq-mode') || 'manual'); }); });
		if (bulkCreate) bulkCreate.addEventListener('click', createBulkItems);
		if (aiGenerate) aiGenerate.addEventListener('click', generateWithAI);
		Array.prototype.forEach.call(createModeInputs, function (input) { input.addEventListener('change', updateAIAvailability); });
		if (bulkInput) bulkInput.addEventListener('input', function (event) { if (event.isTrusted) bulkGeneratedByAI = false; });
		if (addButton) addButton.addEventListener('click', function () { var item = createItem(null, false); if (item) item.querySelector('input').focus(); });
		var expandAll = box.querySelector('.m7tawafaq-expand-all'); if (expandAll) expandAll.addEventListener('click', function () { Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) { setCollapsed(item, false); }); });
		var collapseAll = box.querySelector('.m7tawafaq-collapse-all'); if (collapseAll) collapseAll.addEventListener('click', function () { Array.prototype.forEach.call(list.querySelectorAll('.m7tawafaq-item'), function (item) { setCollapsed(item, true); }); });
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
			if (!title || !style || !state || !icon || !animation || !numbering || !custom || !button || !answer) return;
			root.className = 'm7tawafaq-preview m7tawafaq-style-' + style.value + ' m7tawafaq-icon-' + icon.value + ' m7tawafaq-animation-' + animation.value + (numbering.checked ? ' m7tawafaq-numbered' : '');
			root.querySelector('[data-preview-heading]').textContent = title.value || '';
			var open = state.value === 'first_open'; button.setAttribute('aria-expanded', open ? 'true' : 'false'); answer.hidden = !open;
			root.style.removeProperty('--preview-question'); root.style.removeProperty('--preview-bg'); root.style.removeProperty('--preview-border'); root.style.removeProperty('--preview-icon');
			var sizes = {small:'.92rem', medium:'1.05rem', large:'1.18rem'}; var titleSizes = {small:'1.25rem', medium:'1.55rem', large:'1.9rem'}; var gaps = {tight:'.4rem', normal:'.75rem', wide:'1.15rem'}; var borders = {none:'0', thin:'1px', medium:'2px', thick:'3px'};
			var titleSize = document.querySelector('[data-preview-size="title"]'); var questionSize = document.querySelector('[data-preview-size="question"]'); var answerSize = document.querySelector('[data-preview-size="answer"]'); var spacing = document.querySelector('[data-preview-spacing]'); var borderWidth = document.querySelector('[data-preview-border-width]');
			if (titleSize) root.style.setProperty('--preview-title-size', titleSizes[titleSize.value] || '20px'); if (questionSize) root.style.setProperty('--preview-question-size', sizes[questionSize.value] || 'inherit'); if (answerSize) root.style.setProperty('--preview-answer-size', sizes[answerSize.value] || 'inherit'); if (spacing) root.style.setProperty('--preview-gap', gaps[spacing.value] || '.75rem'); if (borderWidth) root.style.setProperty('--preview-border-width', borders[borderWidth.value] || '1px');
			if (custom.checked) {
				var qColor = document.querySelector('[data-preview-color="question"]'); var bgColor = document.querySelector('[data-preview-color="background"]'); var borderColor = document.querySelector('[data-preview-color="border"]'); var iconColor = document.querySelector('[data-preview-color="icon"]');
				if (qColor) root.style.setProperty('--preview-question', qColor.value); if (bgColor) root.style.setProperty('--preview-bg', bgColor.value); if (borderColor) root.style.setProperty('--preview-border', borderColor.value); if (iconColor) root.style.setProperty('--preview-icon', iconColor.value);
			}
		}
		Array.prototype.forEach.call(document.querySelectorAll('[data-preview-title],[data-preview-style],[data-preview-state],[data-preview-icon],[data-preview-animation],[data-preview-numbering],[data-preview-custom-colors],[data-preview-color],[data-preview-size],[data-preview-spacing],[data-preview-border-width]'), function (control) { control.addEventListener('input', update); control.addEventListener('change', update); });
		button.addEventListener('click', function () { var open = button.getAttribute('aria-expanded') !== 'true'; button.setAttribute('aria-expanded', open ? 'true' : 'false'); answer.hidden = !open; });
		update();
	}

	function initSettingsTabs() {
		var tabs = document.querySelectorAll('[data-m7tawafaq-tab]');
		var panels = document.querySelectorAll('[data-m7tawafaq-panel]');
		if (!tabs.length || !panels.length) return;
		function activate(id) {
			Array.prototype.forEach.call(tabs, function (tab) { var active = tab.getAttribute('data-m7tawafaq-tab') === id; tab.classList.toggle('is-active', active); tab.setAttribute('aria-selected', active ? 'true' : 'false'); });
			Array.prototype.forEach.call(panels, function (panel) { var active = panel.getAttribute('data-m7tawafaq-panel') === id; panel.hidden = !active; panel.classList.toggle('is-active', active); });
			try { if (window.m7tawafaqSettings) window.sessionStorage.setItem(m7tawafaqSettings.activeTabKey || 'm7tawafaqSettingsTab', id); } catch (e) {}
		}
		Array.prototype.forEach.call(tabs, function (tab) { tab.addEventListener('click', function () { activate(tab.getAttribute('data-m7tawafaq-tab')); }); });
		var saved = '';
		var hash = window.location.hash ? window.location.hash.replace('#', '') : '';
		try { if (window.m7tawafaqSettings) saved = window.sessionStorage.getItem(m7tawafaqSettings.activeTabKey || 'm7tawafaqSettingsTab') || ''; } catch (e) {}
		if (hash && document.querySelector('[data-m7tawafaq-tab="' + hash + '"]')) activate(hash);
		else if (saved && document.querySelector('[data-m7tawafaq-tab="' + saved + '"]')) activate(saved);
	}

	function initAITest() {
		var button = document.querySelector('.m7tawafaq-test-ai');
		if (!button || !window.m7tawafaqSettings) return;
		var spinner = document.querySelector('.m7tawafaq-ai-test-spinner');
		var result = document.querySelector('.m7tawafaq-ai-test-result');
		button.addEventListener('click', function () {
			var data = new FormData();
			data.append('action', 'm7tawafaq_test_ai');
			data.append('nonce', m7tawafaqSettings.aiNonce || '');
			button.disabled = true; if (spinner) spinner.classList.add('is-active'); if (result) { result.className = 'm7tawafaq-ai-test-result'; result.textContent = m7tawafaqSettings.testing || 'Testing connection…'; }
			fetch(m7tawafaqSettings.ajaxUrl || window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: data })
				.then(function (response) { return response.json(); })
				.then(function (payload) {
					if (!payload || !payload.success) throw new Error(payload && payload.data && payload.data.message ? payload.data.message : (m7tawafaqSettings.testFailed || 'AI connection test failed.'));
					if (result) { result.classList.add('is-success'); result.textContent = payload.data.message || 'AI connection is working.'; }
				})
				.catch(function (error) { if (result) { result.classList.add('is-error'); result.textContent = error.message || m7tawafaqSettings.testFailed || 'AI connection test failed.'; } })
				.finally(function () { button.disabled = false; if (spinner) spinner.classList.remove('is-active'); });
		});
	}

	function init() { initMetaBox(); initShortcodeCopy(); initPreview(); initSettingsTabs(); initAITest(); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
}());
