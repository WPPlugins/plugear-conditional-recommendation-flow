/**
 * Plugear Conditional Recommendation Flow - Frontend Script
 */
(function() {
	'use strict';

	document.addEventListener('DOMContentLoaded', function() {
		const simulators = document.querySelectorAll('.mqs-simulator');

		simulators.forEach(function(simulator) {
			new PlgMqsSimulator(simulator);
		});
	});

	/**
	 * Dispatch a CustomEvent on both the container (bubbling) and document.
	 *
	 * @param {Element} container Simulator container element.
	 * @param {string}  name      Event name (e.g. "mqs:start").
	 * @param {Object}  detail    Event detail payload.
	 */
	function dispatch(container, name, detail) {
		try {
			const evt = new CustomEvent(name, { detail: detail, bubbles: true, cancelable: false });
			if (container) {
				container.dispatchEvent(evt);
			} else {
				document.dispatchEvent(evt);
			}
		} catch (e) {
			// Older browsers: best-effort fallback.
			try {
				const legacy = document.createEvent('CustomEvent');
				legacy.initCustomEvent(name, true, false, detail);
				(container || document).dispatchEvent(legacy);
			} catch (e2) {}
		}
	}

	/**
	 * Simulator class
	 */
	function PlgMqsSimulator(container) {
		this.container = container;
		this.questionSetId = container.dataset.questionSetId;
		this.postId = parseInt(container.dataset.postId, 10) || 0;
		this.totalQuestions = parseInt(container.dataset.totalQuestions, 10);
		this.currentStep = 1;
		this.answers = {};
		this.startTracked = false;

		this.progressFill = container.querySelector('.mqs-progress-fill');
		this.currentStepEl = container.querySelector('.mqs-current-step');
		this.progressPercent = container.querySelector('.mqs-progress-percent');
		this.questionsContainer = container.querySelector('.mqs-questions-container');
		this.prevButton = container.querySelector('.mqs-prev-button');
		this.resultsContainer = container.querySelector('.mqs-results');
		this.resultsLoading = container.querySelector('.mqs-results-loading');
		this.resultsContent = container.querySelector('.mqs-results-content');
		const nonceField = document.querySelector('input.mqs-nonce[data-set-id="' + (parseInt(this.questionSetId, 10) || 0) + '"]');
		this.nonce = nonceField ? nonceField.value : '';

		this.init();
	}

	PlgMqsSimulator.prototype.init = function() {
		this.bindEvents();
		this.updateProgress();
	};

	PlgMqsSimulator.prototype.dispatch = function(name, detail) {
		const payload = Object.assign({
			container: this.container,
			questionSetId: this.questionSetId,
			postId: this.postId
		}, detail || {});
		dispatch(this.container, name, payload);
	};

	PlgMqsSimulator.prototype.bindEvents = function() {
		const self = this;

		// Choice selection
		this.container.querySelectorAll('.mqs-choice').forEach(function(choice) {
			choice.addEventListener('click', function(e) {
				self.handleChoiceClick(e.currentTarget);
			});
		});

		// Previous button
		if (this.prevButton) {
			this.prevButton.addEventListener('click', function() {
				self.goToPreviousStep();
			});
		}

		// Restart button (delegated)
		this.container.addEventListener('click', function(e) {
			if (e.target.classList.contains('mqs-restart-button')) {
				self.restart();
			}
		});
	};

	PlgMqsSimulator.prototype.handleChoiceClick = function(choice) {
		const step = choice.closest('.mqs-question-step');
		const questionId = step.dataset.questionId;
		const choiceIndex = choice.dataset.choiceIndex;

		// Mark as selected
		step.querySelectorAll('.mqs-choice').forEach(function(c) {
			c.classList.remove('is-selected');
		});
		choice.classList.add('is-selected');

		// Store answer
		this.answers[questionId] = choiceIndex;

		// First answer: dispatch start.
		if (!this.startTracked) {
			this.startTracked = true;
			this.dispatch('mqs:start', { answers: this.answers });
		}

		// Per-answer event.
		this.dispatch('mqs:answer', {
			questionId: questionId,
			choiceId: choiceIndex,
			stepNumber: this.currentStep,
			answers: this.answers
		});

		// Auto advance after short delay
		const self = this;
		setTimeout(function() {
			if (self.currentStep < self.totalQuestions) {
				self.goToNextStep();
			} else {
				self.dispatch('mqs:complete', { answers: self.answers });
				self.showResults();
			}
		}, 300);
	};

	PlgMqsSimulator.prototype.goToNextStep = function() {
		if (this.currentStep >= this.totalQuestions) {
			return;
		}

		const currentStepEl = this.container.querySelector('.mqs-question-step[data-step="' + this.currentStep + '"]');
		const nextStepEl = this.container.querySelector('.mqs-question-step[data-step="' + (this.currentStep + 1) + '"]');

		if (currentStepEl && nextStepEl) {
			currentStepEl.classList.remove('is-active');
			nextStepEl.classList.add('is-active');
			this.currentStep++;
			this.updateProgress();
		}
	};

	PlgMqsSimulator.prototype.goToPreviousStep = function() {
		if (this.currentStep <= 1) {
			return;
		}

		const currentStepEl = this.container.querySelector('.mqs-question-step[data-step="' + this.currentStep + '"]');
		const prevStepEl = this.container.querySelector('.mqs-question-step[data-step="' + (this.currentStep - 1) + '"]');

		if (currentStepEl && prevStepEl) {
			currentStepEl.classList.remove('is-active');
			prevStepEl.classList.add('is-active');
			this.currentStep--;
			this.updateProgress();
		}
	};

	PlgMqsSimulator.prototype.updateProgress = function() {
		const percentage = ((this.currentStep - 1) / this.totalQuestions) * 100;
		this.progressFill.style.width = percentage + '%';
		this.currentStepEl.textContent = this.currentStep;

		// Update percentage display
		if (this.progressPercent) {
			this.progressPercent.textContent = Math.round(percentage) + '%';
		}

		// Update prev button state
		if (this.prevButton) {
			this.prevButton.disabled = (this.currentStep <= 1);
		}
	};

	PlgMqsSimulator.prototype.showResults = function() {
		const self = this;

		// Update progress to 100%
		this.progressFill.style.width = '100%';
		if (this.progressPercent) {
			this.progressPercent.textContent = '100%';
		}

		// Hide questions, show results
		this.questionsContainer.style.display = 'none';
		this.container.querySelector('.mqs-navigation').style.display = 'none';
		this.resultsContainer.style.display = 'block';
		this.resultsLoading.style.display = 'block';
		this.resultsContent.innerHTML = '';

		// Fetch results via AJAX
		const formData = new FormData();
		formData.append('action', 'plg_mqs_get_results');
		formData.append('nonce', this.nonce);
		formData.append('question_set_id', this.questionSetId);

		for (const questionId in this.answers) {
			formData.append('answers[' + questionId + ']', this.answers[questionId]);
		}

		fetch(plgMqsConfig.ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
		.then(function(response) {
			return response.json();
		})
		.then(function(data) {
			self.resultsLoading.style.display = 'none';
			if (data.success) {
				const html = data.data.html;
				const count = data.data.count;

				self.dispatch('mqs:beforeResults', {
					html: html,
					count: count,
					answers: self.answers
				});

				self.resultsContent.innerHTML = html;

				// Embedded forms / third-party plugins: init CF7 forms that were
				// just inserted, and fire a generic "rendered" event so other
				// integrations (WPForms / GF / custom scripts) can hook in.
				self.initEmbeddedForms();

				const resultItems = self.resultsContent.querySelectorAll('.mqs-result-item');

				self.dispatch('mqs:afterResults', {
					html: html,
					count: count,
					answers: self.answers,
					resultItems: resultItems
				});

				// Per-content: synchronous "before show" — DOM exists, paint not yet committed.
				resultItems.forEach(function(item) {
					const contentId = parseInt(item.dataset.contentId, 10) || 0;
					const ctx = {
						contentId: contentId,
						element: item,
						container: self.container,
						questionSetId: self.questionSetId,
						postId: self.postId,
						answers: self.answers
					};
					const beforeEvt = new CustomEvent('mqs:contentBeforeShow', {
						detail: ctx,
						bubbles: true,
						cancelable: false
					});
					item.dispatchEvent(beforeEvt);
				});

				// Per-content: "after show" — after next paint.
				requestAnimationFrame(function() {
					resultItems.forEach(function(item) {
						const contentId = parseInt(item.dataset.contentId, 10) || 0;
						const ctx = {
							contentId: contentId,
							element: item,
							container: self.container,
							questionSetId: self.questionSetId,
							postId: self.postId,
							answers: self.answers
						};
						const showEvt = new CustomEvent('mqs:contentShow', {
							detail: ctx,
							bubbles: true,
							cancelable: false
						});
						item.dispatchEvent(showEvt);
					});
				});
			} else {
				self.showError(data.data.message || plgMqsConfig.i18n.error);
			}
		})
		.catch(function(error) {
			self.resultsLoading.style.display = 'none';
			self.showError(plgMqsConfig.i18n.connectionError);
			console.error('[plg-mqs] Error:', error);
		});
	};

	/**
	 * Show an error message in place of the results (as text, never as markup)
	 *
	 * @param {string} message Message.
	 */
	PlgMqsSimulator.prototype.showError = function(message) {
		const p = document.createElement('p');
		p.className = 'mqs-error';
		p.textContent = String(message);
		this.resultsContent.innerHTML = '';
		this.resultsContent.appendChild(p);
	};

	PlgMqsSimulator.prototype.initEmbeddedForms = function() {
		const container = this.resultsContent;
		if (!container) {
			return;
		}

		this.initContactForm7(container);
		this.renderCloudflareTurnstile(container);

		const evt = new CustomEvent('mqs:results:rendered', {
			detail: { container: container, simulator: this },
			bubbles: true,
			cancelable: false
		});
		container.dispatchEvent(evt);
	};

	PlgMqsSimulator.prototype.initContactForm7 = function(container) {
		if (!window.wpcf7 || typeof window.wpcf7.init !== 'function') {
			return;
		}
		const forms = container.querySelectorAll('.wpcf7 > form');
		forms.forEach(function(form) {
			try {
				window.wpcf7.init(form);
				const wrapper = form.closest('.wpcf7');
				if (wrapper && wrapper.classList.contains('no-js')) {
					wrapper.classList.replace('no-js', 'js');
				}
			} catch (e) {
				if (window.console && console.warn) {
					console.warn('[plg-mqs] CF7 init failed', e);
				}
			}
		});
	};

	// Cloudflare Turnstile の api.js は DOMContentLoaded 時にのみ
	// `.cf-turnstile` を自動スキャンするため、AJAX 注入された widget は
	// 描画されない。明示的に turnstile.render() を呼び直して救済する。
	PlgMqsSimulator.prototype.renderCloudflareTurnstile = function(container) {
		if (!window.turnstile || typeof window.turnstile.render !== 'function') {
			return;
		}
		const widgets = container.querySelectorAll('.cf-turnstile');
		widgets.forEach(function(el) {
			if (el.dataset.plgMqsRendered === '1') {
				return;
			}
			const sitekey = el.dataset.sitekey;
			if (!sitekey) {
				return;
			}
			try {
				window.turnstile.render(el, {
					sitekey: sitekey,
					'response-field-name': el.dataset.responseFieldName || '_wpcf7_turnstile_response',
					action: el.dataset.action || undefined,
					appearance: el.dataset.appearance || undefined,
					size: el.dataset.size || undefined,
					theme: el.dataset.theme || undefined,
					language: el.dataset.language || undefined
				});
				el.dataset.plgMqsRendered = '1';
			} catch (e) {
				if (window.console && console.warn) {
					console.warn('[plg-mqs] Turnstile render failed', e);
				}
			}
		});
	};

	PlgMqsSimulator.prototype.restart = function() {
		this.currentStep = 1;
		this.answers = {};
		this.startTracked = false;

		// Reset UI
		this.container.querySelectorAll('.mqs-question-step').forEach(function(step, index) {
			step.classList.toggle('is-active', index === 0);
			step.querySelectorAll('.mqs-choice').forEach(function(choice) {
				choice.classList.remove('is-selected');
			});
		});

		this.questionsContainer.style.display = '';
		this.container.querySelector('.mqs-navigation').style.display = '';
		this.resultsContainer.style.display = 'none';
		this.updateProgress();

		this.dispatch('mqs:restart', {});
	};

	// Expose for external use
	window.PlgMqsSimulator = PlgMqsSimulator;

})();
