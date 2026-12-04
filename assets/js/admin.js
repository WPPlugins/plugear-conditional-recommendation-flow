/**
 * Plugear Conditional Recommendation Flow - Admin Script
 */
(function($) {
	'use strict';

	let presetApplying = false;

	$(document).ready(function() {
		initColorPickers();
		initColorPresets();
		initAdvancedToggle();
		initChoicesManager();
		initShortcodeCopy();
		initAnswerMatrix();
		initSettingsTabs();
		initQuestionsSortable();
		initAddQuestionsModal();
		initBorderToggle();
	});

	/**
	 * Initialize color pickers
	 */
	function initColorPickers() {
		$('.mqs-color-picker').wpColorPicker({
			change: function() {
				markPresetAsCustom();
			},
			clear: function() {
				markPresetAsCustom();
			}
		});
	}

	/**
	 * Mark color preset as custom (when user manually changes a color)
	 */
	function markPresetAsCustom() {
		if (presetApplying) {
			return;
		}
		$('input[name="plg_mqs_color_preset_radio"]').prop('checked', false);
		$('#_plg_mqs_color_preset').val('custom');
	}

	/**
	 * Initialize color preset selector
	 */
	function initColorPresets() {
		const $selector = $('.mqs-preset-selector');
		const $hiddenInput = $('#_plg_mqs_color_preset');

		if (!$selector.length) {
			return;
		}

		$selector.on('change', 'input[type="radio"]', function() {
			const colors = $(this).data('colors');
			const presetKey = $(this).val();

			if (!colors) {
				return;
			}

			$hiddenInput.val(presetKey);

			presetApplying = true;

			// Preset key => id of the color field (the same string as the meta key).
			const colorFields = {
				background_color: '_plg_mqs_background_color',
				text_color: '_plg_mqs_text_color',
				button_color: '_plg_mqs_button_color',
				button_text_color: '_plg_mqs_button_text_color',
				back_button_color: '_plg_mqs_back_button_color',
				progress_color: '_plg_mqs_progress_color',
				border_color: '_plg_mqs_border_color'
			};

			$.each(colorFields, function(field, inputId) {
				if (colors[field]) {
					const $input = $('#' + inputId);
					if ($input.length) {
						$input.wpColorPicker('color', colors[field]);
					}
				}
			});

			setTimeout(function() {
				presetApplying = false;
			}, 200);
		});
	}

	/**
	 * Initialize advanced color settings toggle
	 */
	function initAdvancedToggle() {
		const $toggle = $('#mqs-color-advanced-toggle');
		const $section = $('#mqs-advanced-colors');

		if (!$toggle.length) {
			return;
		}

		$toggle.on('click', function() {
			const $button = $(this);
			$section.slideToggle(200, function() {
				if ($section.is(':visible')) {
					$button.addClass('is-open');
					$section.find('.mqs-color-picker').each(function() {
						if (!$(this).closest('.wp-picker-container').length) {
							$(this).wpColorPicker({
								change: function() {
									markPresetAsCustom();
								},
								clear: function() {
									markPresetAsCustom();
								}
							});
						}
					});
				} else {
					$button.removeClass('is-open');
				}
			});
		});
	}

	/**
	 * Initialize settings tabs (Design / Question Management)
	 */
	function initSettingsTabs() {
		const $container = $('.mqs-settings-tabs');

		if (!$container.length) {
			return;
		}

		$container.on('click', '.mqs-tab-button', function(e) {
			e.preventDefault();
			const $button = $(this);
			const tabId = $button.data('tab');

			// Update button states
			$container.find('.mqs-tab-button').removeClass('is-active');
			$button.addClass('is-active');

			// Update content visibility
			$container.find('.mqs-tab-content').removeClass('is-active');
			$container.find('.mqs-tab-content[data-tab="' + tabId + '"]').addClass('is-active');

			// Re-init color pickers when switching to design tab
			if (tabId === 'design') {
				$container.find('.mqs-color-picker').each(function() {
					if (!$(this).closest('.wp-picker-container').length) {
						$(this).wpColorPicker({
							change: function() {
								markPresetAsCustom();
							},
							clear: function() {
								markPresetAsCustom();
							}
						});
					}
				});
			}
		});
	}

	/**
	 * Initialize border toggle (show/hide border options)
	 */
	function initBorderToggle() {
		const $checkbox = $('#_plg_mqs_enable_border');
		const $options = $('.mqs-border-options');

		if (!$checkbox.length) {
			return;
		}

		$checkbox.on('change', function() {
			if ($(this).is(':checked')) {
				$options.slideDown(200);
			} else {
				$options.slideUp(200);
			}
		});
	}

	/**
	 * Initialize questions sortable (drag & drop ordering)
	 */
	function initQuestionsSortable() {
		const $list = $('#mqs-questions-sortable');
		const $orderInput = $('#mqs-question-order-input');
		const $deleteModal = $('#mqs-delete-confirm-modal');
		const $deleteConfirmBtn = $('#mqs-delete-confirm');
		const $deleteCancelBtn = $('#mqs-delete-cancel');
		let $itemToDelete = null;

		if (!$list.length) {
			return;
		}

		$list.sortable({
			handle: '.mqs-question-handle',
			placeholder: 'mqs-question-item ui-sortable-placeholder',
			update: function() {
				updateQuestionNumbers();
				updateQuestionOrderInput();
			}
		});

		// Delete button handler - show modal
		$list.on('click', '.mqs-question-remove', function() {
			$itemToDelete = $(this).closest('.mqs-question-item');
			$deleteModal.removeClass('mqs-is-hidden');
		});

		// Delete modal - cancel
		$deleteCancelBtn.on('click', closeDeleteModal);
		$deleteModal.find('.mqs-modal-overlay, .mqs-modal-close').on('click', closeDeleteModal);

		// Delete modal - confirm
		$deleteConfirmBtn.on('click', function() {
			if ($itemToDelete) {
				$itemToDelete.fadeOut(200, function() {
					$(this).remove();
					updateQuestionNumbers();
					updateQuestionOrderInput();

					// Show empty message if no questions left
					if ($list.children().length === 0) {
						$list.addClass('is-empty');
						$('.mqs-no-questions').show();
					}
				});
			}
			closeDeleteModal();
		});

		// ESC key to close delete modal
		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' && $deleteModal.is(':visible')) {
				closeDeleteModal();
			}
		});

		function closeDeleteModal() {
			$deleteModal.addClass('mqs-is-hidden');
			$itemToDelete = null;
		}

		function updateQuestionNumbers() {
			$list.find('.mqs-question-item').each(function(index) {
				$(this).find('.mqs-question-number').text(index + 1);
			});
		}

		function updateQuestionOrderInput() {
			const order = [];
			$list.find('.mqs-question-item').each(function() {
				order.push($(this).data('question-id'));
			});
			$orderInput.val(order.join(','));
		}
	}

	/**
	 * Show temporary notice
	 */
	function showNotice(message, type) {
		const $notice = $('<div class="mqs-notice mqs-notice-' + escapeHtml(type) + '">' + escapeHtml(message) + '</div>');
		$('#mqs-questions-sortable').before($notice);

		setTimeout(function() {
			$notice.fadeOut(300, function() {
				$notice.remove();
			});
		}, 2000);
	}

	/**
	 * Initialize choices manager
	 */
	function initChoicesManager() {
		const $list = $('#mqs-choices-list');
		const $addButton = $('#mqs-add-choice');
		const template = $('#mqs-choice-template').html();

		if (!$list.length) {
			return;
		}

		// Make sortable
		$list.sortable({
			handle: '.mqs-choice-handle',
			placeholder: 'mqs-choice-item ui-sortable-placeholder',
			update: function() {
				updateChoiceNumbers();
				updateChoiceNames();
			}
		});

		// Add choice
		$addButton.on('click', function() {
			const count = $list.find('.mqs-choice-item').length;
			const newIndex = count;
			const html = template
				.replace(/\{\{INDEX\}\}/g, newIndex)
				.replace(/\{\{NUMBER\}\}/g, newIndex + 1);

			$list.append(html);
			updateChoiceNumbers();
		});

		// Remove choice
		$list.on('click', '.mqs-remove-choice', function() {
			const $item = $(this).closest('.mqs-choice-item');
			const count = $list.find('.mqs-choice-item').length;

			if (count <= 2) {
				alert(plgMqsAdmin.i18n.choiceMinAlert);
				return;
			}

			$item.slideUp(200, function() {
				$item.remove();
				updateChoiceNumbers();
				updateChoiceNames();
				$('#mqs-choice-delete-warning').slideDown(200);
			});
		});

		function updateChoiceNumbers() {
			$list.find('.mqs-choice-item').each(function(index) {
				$(this).find('.mqs-choice-number').text(plgMqsAdmin.i18n.choiceLabel.replace(/%(?:1\$)?d/, String(index + 1)));
			});
		}

		function updateChoiceNames() {
			$list.find('.mqs-choice-item').each(function(index) {
				$(this).attr('data-index', index);
				$(this).find('input').each(function() {
					let name = $(this).attr('name');
					if (name) {
						name = name.replace(/\[\d+\]/, '[' + index + ']');
						$(this).attr('name', name);
					}
				});
			});
		}
	}

	/**
	 * Initialize shortcode copy
	 */
	function initShortcodeCopy() {
		function setLabel($btn, text) {
			const $label = $btn.find('.mqs-copy-shortcode-label');
			if ($label.length) {
				$label.text(text);
			} else {
				$btn.text(text);
			}
		}

		function flashCopied($btn, holdMs) {
			$btn.addClass('is-copied');
			setLabel($btn, plgMqsAdmin.i18n.copied);
			setTimeout(function() {
				$btn.removeClass('is-copied');
				setLabel($btn, plgMqsAdmin.i18n.copy);
			}, holdMs);
		}

		$('.mqs-copy-shortcode').on('click', function() {
			const $button = $(this);
			const shortcode = $button.data('shortcode');

			// List table copy (data attribute)
			if (shortcode) {
				navigator.clipboard.writeText(shortcode).then(function() {
					flashCopied($button, 1500);
				}).catch(function(err) {
					console.error('Copy failed:', err);
				});
				return;
			}

			// Meta box copy (input field, may be inside .mqs-shortcode-group wrapper)
			let $input = $button.closest('.mqs-shortcode-group').find('.mqs-shortcode-input');
			if (!$input.length) {
				$input = $button.siblings('.mqs-shortcode-input');
			}
			$input.select();

			try {
				document.execCommand('copy');
				flashCopied($button, 2000);
			} catch (err) {
				console.error('Copy failed:', err);
			}
		});
	}

	/**
	 * Initialize answer matrix (AJAX reload on question set change)
	 */
	function initAnswerMatrix() {
		const $selector = $('#_plg_mqs_question_set_id');
		const $container = $('#mqs-matrix-container');

		if (!$selector.length) {
			return;
		}

		$selector.on('change', function() {
			const questionSetId = $(this).val();

			if (!questionSetId) {
				$container.html('<p class="mqs-select-set-message">' + escapeHtml(plgMqsAdmin.i18n.selectQuestionSet) + '</p>');
				return;
			}

			$container.html('<p>' + escapeHtml(plgMqsAdmin.i18n.loading) + '</p>');

			$.ajax({
				url: plgMqsAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'plg_mqs_get_answer_matrix',
					nonce: plgMqsAdmin.nonce,
					question_set_id: questionSetId,
					post_id: $('#post_ID').val()
				},
				success: function(response) {
					if (response.success) {
						$container.html(response.data.html);
					} else {
						$container.html('<p class="mqs-error">' + escapeHtml(response.data.message || plgMqsAdmin.i18n.error) + '</p>');
					}
				},
				error: function() {
					$container.html('<p class="mqs-error">' + escapeHtml(plgMqsAdmin.i18n.connectionError) + '</p>');
				}
			});
		});
	}

	/**
	 * Initialize add questions modal
	 */
	function initAddQuestionsModal() {
		const $modal = $('#mqs-add-questions-modal');
		const $openButton = $('#mqs-open-add-questions-modal');
		const $closeButton = $modal.find('.mqs-modal-close, #mqs-modal-cancel');
		const $overlay = $modal.find('.mqs-modal-overlay');
		const $addButton = $('#mqs-add-selected-questions');
		const $loading = $modal.find('.mqs-modal-loading');
		const $questionsList = $modal.find('.mqs-modal-questions-list');
		const $empty = $modal.find('.mqs-modal-empty');
		const $sortableList = $('#mqs-questions-sortable');

		if (!$modal.length || !$openButton.length) {
			return;
		}

		const questionSetId = $sortableList.data('question-set-id');

		// Open modal
		$openButton.on('click', function() {
			$modal.removeClass('mqs-is-hidden');
			loadAvailableQuestions();
		});

		// Close modal
		$closeButton.on('click', closeModal);
		$overlay.on('click', closeModal);

		// ESC key to close
		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' && $modal.is(':visible')) {
				closeModal();
			}
		});

		// Toggle add button state based on checkbox selection
		$questionsList.on('change', 'input[type="checkbox"]', function() {
			const checkedCount = $questionsList.find('input[type="checkbox"]:checked').length;
			$addButton.prop('disabled', checkedCount === 0);
		});

		// Add selected questions (no AJAX, just update DOM and hidden input)
		$addButton.on('click', function() {
			const $checked = $questionsList.find('input[type="checkbox"]:checked');

			if ($checked.length === 0) {
				return;
			}

			const startNumber = $sortableList.children().length;
			let addedCount = 0;

			$checked.each(function(i) {
				const $cb = $(this);
				const id = $cb.val();
				// attr(), not data(): data() turns a title such as "123" or "true" into a number or a boolean.
				const title = $cb.attr('data-title');
				const editUrl = $cb.attr('data-edit-url');

				const $item = $('<li class="mqs-question-item" data-question-id="' + escapeHtml(id) + '">' +
					'<span class="mqs-question-handle dashicons dashicons-menu"></span>' +
					'<span class="mqs-question-number">' + (startNumber + i + 1) + '</span>' +
					'<span class="mqs-question-title">' + escapeHtml(title) + '</span>' +
					'<a href="' + escapeHtml(editUrl) + '" class="mqs-question-edit" target="_blank">' + escapeHtml(plgMqsAdmin.i18n.edit) + ' <span class="dashicons dashicons-external"></span></a>' +
					'<button type="button" class="mqs-question-remove" title="' + escapeHtml(plgMqsAdmin.i18n.delete) + '">&times;</button>' +
					'</li>');
				$sortableList.append($item);
				addedCount++;
			});

			// Update hidden input
			updateQuestionOrderInput();

			// 空状態の解除
			$sortableList.removeClass('is-empty');
			$('.mqs-no-questions').hide();

			showNotice(plgMqsAdmin.i18n.questionsAdded.replace(/%(?:1\$)?d/, String(addedCount)), 'success');
			closeModal();
		});

		function updateQuestionOrderInput() {
			const order = [];
			$sortableList.find('.mqs-question-item').each(function() {
				order.push($(this).data('question-id'));
			});
			$('#mqs-question-order-input').val(order.join(','));
		}

		function closeModal() {
			$modal.addClass('mqs-is-hidden');
			$questionsList.empty();
			$addButton.prop('disabled', true).text(plgMqsAdmin.i18n.addSelectedQuestions);
		}

		function loadAvailableQuestions() {
			$loading.show();
			$questionsList.hide().empty();
			$empty.hide();
			$addButton.prop('disabled', true);

			$.ajax({
				url: plgMqsAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'plg_mqs_get_available_questions',
					nonce: plgMqsAdmin.nonce,
					question_set_id: questionSetId,
					current_questions: $('#mqs-question-order-input').val()
				},
				success: function(response) {
					$loading.hide();

					if (response.success && response.data.questions.length > 0) {
						let html = '';
						let hasAvailable = false;

						$.each(response.data.questions, function(i, question) {
							if (question.is_added) {
								html += '<label class="mqs-modal-question-item is-added">';
								html += '<span class="mqs-modal-question-checkbox"></span>';
								html += '<span class="mqs-modal-question-title">' + escapeHtml(question.title) + '</span>';
								html += '<span class="mqs-modal-question-status">' + escapeHtml(plgMqsAdmin.i18n.alreadyAdded) + '</span>';
								html += '</label>';
							} else {
								hasAvailable = true;
								html += '<label class="mqs-modal-question-item">';
								html += '<input type="checkbox" value="' + escapeHtml(question.id) + '" data-title="' + escapeHtml(question.title) + '" data-edit-url="' + escapeHtml(question.edit_url) + '" />';
								html += '<span class="mqs-modal-question-title">' + escapeHtml(question.title) + '</span>';
								html += '</label>';
							}
						});

						$questionsList.html(html).show();

						if (!hasAvailable) {
							$empty.text(plgMqsAdmin.i18n.allQuestionsAdded).show();
						}
					} else {
						$empty.text(plgMqsAdmin.i18n.noQuestionsAvailable).show();
					}
				},
				error: function() {
					$loading.hide();
					$empty.text(plgMqsAdmin.i18n.loadQuestionsFailed).show();
				}
			});
		}

	}

	/**
	 * Escape a value for HTML text and for quoted attribute values
	 *
	 * Escapes the quotes too: the markup above puts values inside attributes.
	 *
	 * @param {*} text Value; null and undefined become an empty string.
	 * @return {string} Escaped text.
	 */
	function escapeHtml(text) {
		return String(text === null || text === undefined ? '' : text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

})(jQuery);
