(function (blocks, element, i18n, blockEditor, components, data) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var strings = window.m7tawafaqBlock || {};
	var useSelect = data.useSelect;

	blocks.registerBlockType('m7tawa-faq-manager-posts/faq', {
		apiVersion: 3,
		title: strings.title || __('M7tawa FAQ', 'm7tawa-faq-manager-posts'),
		description: strings.description || __('Displays the FAQ items saved for this post.', 'm7tawa-faq-manager-posts'),
		icon: 'editor-help',
		category: 'widgets',
		supports: { html: false, multiple: false },
		edit: function () {
			var count = useSelect(function (select) {
				var meta = select('core/editor').getEditedPostAttribute('meta') || {};
				var items = meta._m7tawafaq_faq_items || [];
				var visibleCount = 0;
				items.forEach(function (item) { if (!item || !item.hidden) visibleCount++; });
				return visibleCount;
			}, []);

			return el(
				'div',
				blockEditor.useBlockProps({ className: 'm7tawafaq-block-placeholder' }),
				el(components.Placeholder, {
					icon: 'editor-help',
					label: strings.title || __('M7tawa FAQ', 'm7tawa-faq-manager-posts'),
					instructions: count
						? (count === 1 ? (strings.oneItem || 'One FAQ item will be displayed here.') : i18n.sprintf(strings.manyItems || '%d FAQ items will be displayed here.', count))
						: (strings.emptyMessage || __('Add FAQ items in the M7tawa FAQ meta box, then update the post.', 'm7tawa-faq-manager-posts'))
				})
			);
		},
		save: function () { return null; }
	});
}(window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components, window.wp.data));
