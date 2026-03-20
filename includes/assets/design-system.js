/**
 * AI Power - Design System JavaScript Components
 * 
 * Reusable JavaScript components and utilities
 * Version: 1.0.0
 * 
 * @package AI_Power
 * @since 1.0.1
 */

(function(window, document) {
    'use strict';
    
    // Namespace for design system
    window.ci9aip = window.ci9aip || {};
    window.ci9aip.DesignSystem = {};
    
    const DS = window.ci9aip.DesignSystem;
    
    /* ============================================
       SPINNER COMPONENT
       ============================================ */
    
    DS.Spinner = {
        /**
         * Create a spinner element
         * @param {Object} options - Spinner options
         * @param {string} options.size - Size: 'sm', 'base', 'lg'
         * @param {string} options.variant - Variant: 'primary', 'ai', 'success'
         * @param {string} options.text - Optional text to display
         * @returns {HTMLElement}
         */
        create: function(options = {}) {
            const { size = 'base', variant = 'primary', text = '' } = options;
            
            const spinner = document.createElement('div');
            spinner.className = `aip-spinner aip-spinner--${size} aip-spinner--${variant}`;
            
            if (text) {
                const container = document.createElement('div');
                container.className = 'aip-flex aip-flex--center';
                container.appendChild(spinner);
                
                const textEl = document.createElement('span');
                textEl.textContent = text;
                textEl.className = 'aip-text--sm';
                container.appendChild(textEl);
                
                return container;
            }
            
            return spinner;
        },
        
        /**
         * Show spinner in target element
         * @param {HTMLElement} target - Target element
         * @param {Object} options - Spinner options
         */
        show: function(target, options = {}) {
            const spinner = this.create(options);
            spinner.classList.add('aip-fade-in');
            target.appendChild(spinner);
            return spinner;
        },
        
        /**
         * Remove spinner from target
         * @param {HTMLElement} target - Target element
         */
        remove: function(target) {
            const spinners = target.querySelectorAll('.aip-spinner, .aip-flex:has(.aip-spinner)');
            spinners.forEach(spinner => spinner.remove());
        }
    };
    
    /* ============================================
       OVERLAY COMPONENT
       ============================================ */
    
    DS.Overlay = {
        /**
         * Create an overlay with content
         * @param {Object} options - Overlay options
         * @param {string} options.text - Text to display
         * @param {string} options.variant - Variant: 'processing', 'success', 'error'
         * @param {boolean} options.spinner - Show spinner
         * @returns {HTMLElement}
         */
        create: function(options = {}) {
            const { text = '', variant = 'processing', spinner = true } = options;
            
            const overlay = document.createElement('div');
            overlay.className = 'aip-overlay aip-fade-in';
            
            const content = document.createElement('div');
            content.className = 'aip-overlay__content';
            
            if (spinner) {
                const spinnerEl = DS.Spinner.create({ 
                    size: 'base', 
                    variant: variant === 'processing' ? 'primary' : variant 
                });
                content.appendChild(spinnerEl);
            }
            
            if (text) {
                const textEl = document.createElement('span');
                textEl.textContent = text;
                textEl.className = 'aip-text';
                content.appendChild(textEl);
            }
            
            overlay.appendChild(content);
            return overlay;
        },
        
        /**
         * Show overlay on target element
         * @param {HTMLElement} target - Target element
         * @param {Object} options - Overlay options
         */
        show: function(target, options = {}) {
            target.style.position = 'relative';
            target.classList.add('aip-processing');
            
            const overlay = this.create(options);
            target.appendChild(overlay);
            
            return overlay;
        },
        
        /**
         * Remove overlay from target
         * @param {HTMLElement} target - Target element
         */
        remove: function(target) {
            target.classList.remove('aip-processing');
            const overlays = target.querySelectorAll('.aip-overlay');
            overlays.forEach(overlay => overlay.remove());
        }
    };
    
    /* ============================================
       BUTTON COMPONENT
       ============================================ */
    
    DS.Button = {
        /**
         * Create a button element
         * @param {Object} options - Button options
         * @param {string} options.text - Button text
         * @param {string} options.variant - Variant: 'primary', 'secondary', 'ai', 'success', 'danger'
         * @param {string} options.size - Size: 'sm', 'base', 'lg'
         * @param {string} options.icon - Icon (emoji or dashicon)
         * @param {Function} options.onClick - Click handler
         * @returns {HTMLElement}
         */
        create: function(options = {}) {
            const { 
                text = '', 
                variant = 'primary', 
                size = 'base', 
                icon = '', 
                onClick = null,
                disabled = false
            } = options;
            
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `aip-btn aip-btn--${variant} aip-btn--${size}`;
            button.disabled = disabled;
            
            if (icon) {
                const iconEl = document.createElement('span');
                iconEl.textContent = icon;
                button.appendChild(iconEl);
            }
            
            if (text) {
                const textEl = document.createElement('span');
                textEl.textContent = text;
                button.appendChild(textEl);
            }
            
            if (onClick) {
                button.addEventListener('click', onClick);
            }
            
            return button;
        },
        
        /**
         * Set button loading state
         * @param {HTMLElement} button - Button element
         * @param {boolean} loading - Loading state
         * @param {string} loadingText - Text to show while loading
         */
        setLoading: function(button, loading, loadingText = 'Loading...') {
            if (loading) {
                button.dataset.originalText = button.textContent;
                button.disabled = true;
                button.innerHTML = '';
                
                const spinner = DS.Spinner.create({ size: 'sm' });
                const text = document.createElement('span');
                text.textContent = loadingText;
                
                button.appendChild(spinner);
                button.appendChild(text);
            } else {
                button.disabled = false;
                button.textContent = button.dataset.originalText || '';
                delete button.dataset.originalText;
            }
        }
    };
    
    /* ============================================
       STATUS COMPONENT
       ============================================ */
    
    DS.Status = {
        /**
         * Create a status element
         * @param {Object} options - Status options
         * @param {string} options.text - Status text
         * @param {string} options.variant - Variant: 'success', 'ai', 'warning', 'error', 'processing'
         * @param {string} options.icon - Icon (emoji)
         * @returns {HTMLElement}
         */
        create: function(options = {}) {
            const { text = '', variant = 'processing', icon = '' } = options;
            
            const status = document.createElement('div');
            status.className = `aip-status aip-status--${variant}`;
            
            if (icon) {
                const iconEl = document.createElement('span');
                iconEl.textContent = icon;
                status.appendChild(iconEl);
            }
            
            if (text) {
                const textEl = document.createElement('span');
                textEl.textContent = text;
                status.appendChild(textEl);
            }
            
            return status;
        },
        
        /**
         * Update status in target element
         * @param {HTMLElement} target - Target element
         * @param {Object} options - Status options
         */
        update: function(target, options = {}) {
            // Remove existing status
            const existingStatus = target.querySelector('.aip-status');
            if (existingStatus) {
                existingStatus.remove();
            }
            
            const status = this.create(options);
            status.classList.add('aip-fade-in');
            target.appendChild(status);
            
            return status;
        }
    };
    
    /* ============================================
       CARD COMPONENT
       ============================================ */
    
    DS.Card = {
        /**
         * Create a card element
         * @param {Object} options - Card options
         * @param {string} options.variant - Variant: 'base', 'elevated', 'success', 'ai', 'warning', 'error'
         * @param {string} options.content - HTML content
         * @returns {HTMLElement}
         */
        create: function(options = {}) {
            const { variant = 'base', content = '' } = options;
            
            const card = document.createElement('div');
            card.className = `aip-card aip-card--${variant}`;
            
            if (content) {
                card.innerHTML = content;
            }
            
            return card;
        },
        
        /**
         * Set card state
         * @param {HTMLElement} card - Card element
         * @param {string} state - State: 'processing', 'success', 'ai', 'error'
         */
        setState: function(card, state) {
            // Remove existing state classes
            card.classList.remove('aip-card--success', 'aip-card--ai', 'aip-card--error', 'aip-processing');
            
            if (state === 'processing') {
                card.classList.add('aip-processing');
            } else {
                card.classList.add(`aip-card--${state}`);
            }
        }
    };
    
    /* ============================================
       NOTIFICATION COMPONENT
       ============================================ */
    
    DS.Notification = {
        /**
         * Show notification
         * @param {Object} options - Notification options
         * @param {string} options.message - Message text
         * @param {string} options.type - Type: 'success', 'error', 'warning', 'info'
         * @param {number} options.duration - Auto-hide duration (0 = no auto-hide)
         * @param {HTMLElement} options.target - Target container
         */
        show: function(options = {}) {
            const { 
                message = '', 
                type = 'info', 
                duration = 5000, 
                target = document.body 
            } = options;
            
            const notification = document.createElement('div');
            notification.className = `notice notice-${type} aip-fade-in`;
            
            // Detectar se a admin bar do WordPress está presente e ajustar posicionamento
            const adminBar = document.getElementById('wpadminbar');
            const adminBarHeight = adminBar ? adminBar.offsetHeight : 0;
            const topPosition = adminBarHeight > 0 ? adminBarHeight + 10 : 42; // 10px de margem extra
            
            notification.style.cssText = `
                position: fixed;
                top: ${topPosition}px;
                right: 20px;
                z-index: 999999;
                max-width: 400px;
                box-shadow: var(--aip-shadow-lg);
            `;
            
            const content = document.createElement('p');
            content.textContent = message;
            notification.appendChild(content);
            
            // Add close button
            const closeBtn = document.createElement('button');
            closeBtn.className = 'notice-dismiss';
            closeBtn.innerHTML = '<span class="screen-reader-text">Dismiss</span>';
            closeBtn.addEventListener('click', () => notification.remove());
            notification.appendChild(closeBtn);
            
            target.appendChild(notification);
            
            // Auto-hide
            if (duration > 0) {
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, duration);
            }
            
            return notification;
        }
    };
    
    /* ============================================
       AJAX UTILITIES
       ============================================ */
    
    DS.Ajax = {
        /**
         * Make AJAX request with loading states
         * @param {Object} options - Request options
         * @param {string} options.action - WordPress AJAX action
         * @param {Object} options.data - Request data
         * @param {HTMLElement} options.button - Button to show loading state
         * @param {HTMLElement} options.target - Target for overlay
         * @param {string} options.loadingText - Loading text
         * @param {Function} options.onSuccess - Success callback
         * @param {Function} options.onError - Error callback
         */
        request: function(options = {}) {
            const {
                action = '',
                data = {},
                button = null,
                target = null,
                loadingText = 'Processing...',
                onSuccess = null,
                onError = null
            } = options;
            
            // Prepare form data
            const formData = new FormData();
            formData.append('action', action);
            
            // Add data
            Object.keys(data).forEach(key => {
                formData.append(key, data[key]);
            });
            
            // Show loading states
            let overlay = null;
            if (button) {
                DS.Button.setLoading(button, true, loadingText);
            }
            if (target) {
                overlay = DS.Overlay.show(target, { text: loadingText });
            }
            
            // Make request
            return fetch(ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP Error: ${response.status}`);
                }
                return response.json();
            })
            .then(result => {
                if (!result.success) {
                    throw new Error(result.message || 'Unknown error');
                }
                
                if (onSuccess) {
                    onSuccess(result.data);
                }
                
                return result.data;
            })
            .catch(error => {
                if (onError) {
                    onError(error);
                } else {
                    DS.Notification.show({
                        message: error.message,
                        type: 'error'
                    });
                }
                throw error;
            })
            .finally(() => {
                // Remove loading states
                if (button) {
                    DS.Button.setLoading(button, false);
                }
                if (target && overlay) {
                    DS.Overlay.remove(target);
                }
            });
        }
    };
    
    /* ============================================
       FORM UTILITIES
       ============================================ */
    
    DS.Form = {
        /**
         * Serialize form data to object
         * @param {HTMLFormElement} form - Form element
         * @returns {Object}
         */
        serialize: function(form) {
            const formData = new FormData(form);
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                if (data[key]) {
                    // Handle multiple values
                    if (Array.isArray(data[key])) {
                        data[key].push(value);
                    } else {
                        data[key] = [data[key], value];
                    }
                } else {
                    data[key] = value;
                }
            }
            
            return data;
        },
        
        /**
         * Validate form fields
         * @param {HTMLFormElement} form - Form element
         * @param {Object} rules - Validation rules
         * @returns {boolean}
         */
        validate: function(form, rules = {}) {
            let isValid = true;
            
            // Clear existing errors
            form.querySelectorAll('.aip-error').forEach(el => el.remove());
            form.querySelectorAll('.aip-invalid').forEach(el => {
                el.classList.remove('aip-invalid');
            });
            
            Object.keys(rules).forEach(fieldName => {
                const field = form.querySelector(`[name="${fieldName}"]`);
                const rule = rules[fieldName];
                
                if (!field) return;
                
                let fieldValid = true;
                let errorMessage = '';
                
                // Required validation
                if (rule.required && !field.value.trim()) {
                    fieldValid = false;
                    errorMessage = rule.requiredMessage || 'This field is required';
                }
                
                // Custom validation
                if (fieldValid && rule.validate) {
                    const customResult = rule.validate(field.value);
                    if (customResult !== true) {
                        fieldValid = false;
                        errorMessage = customResult;
                    }
                }
                
                if (!fieldValid) {
                    isValid = false;
                    field.classList.add('aip-invalid');
                    
                    const errorEl = document.createElement('span');
                    errorEl.className = 'aip-error';
                    errorEl.textContent = errorMessage;
                    field.parentNode.appendChild(errorEl);
                }
            });
            
            return isValid;
        }
    };
    
    /* ============================================
       SELECTION COMPONENT
       ============================================ */
    
    DS.Selection = {
        /**
         * Initialize selection cards
         * @param {string} containerSelector - Container selector
         * @param {Object} options - Options
         * @param {Function} options.onChange - Change callback
         */
        init: function(containerSelector, options = {}) {
            const { onChange = null } = options;
            const container = document.querySelector(containerSelector);
            
            if (!container) return;
            
            const cards = container.querySelectorAll('.aip-selection-card');
            const hiddenInput = container.querySelector('input[type="hidden"]');
            
            cards.forEach(card => {
                card.addEventListener('click', function() {
                    // Remove selected state from all cards
                    cards.forEach(c => c.classList.remove('aip-selection-card--selected'));
                    
                    // Add selected state to clicked card
                    this.classList.add('aip-selection-card--selected');
                    
                    // Update hidden input
                    const value = this.dataset.value || this.dataset.sourceType;
                    if (hiddenInput) {
                        hiddenInput.value = value;
                    }
                    
                    // Trigger change callback
                    if (onChange) {
                        onChange(value, this);
                    }
                    
                    // Trigger change event
                    if (hiddenInput) {
                        hiddenInput.dispatchEvent(new Event('change'));
                    }
                });
            });
        }
    };
    
    /* ============================================
       POST CREATION UTILITIES
       ============================================ */
    
    DS.PostCreation = {
        /**
         * Create post directly
         * @param {Object} options - Options
         * @param {Object} options.itemData - Item data
         * @param {number} options.sourceId - Source ID
         * @param {HTMLElement} options.button - Button element
         * @param {HTMLElement} options.card - Card element
         * @param {Function} options.onSuccess - Success callback
         */
        createDirect: function(options = {}) {
            const { itemData, sourceId, button, card, onSuccess = null } = options;
            
            return DS.Ajax.request({
                action: 'ci9aip_create_direct_post',
                data: {
                    source_id: sourceId,
                    item_data: JSON.stringify(itemData),
                    _wpnonce: window.ci9aip_nonces?.create_direct_post || ''
                },
                button: button,
                target: card,
                loadingText: window.ci9aip_i18n?.creating || 'Creating...',
                onSuccess: function(data) {
                    DS.Card.setState(card, 'success');
                    
                    const statusEl = card.querySelector('.aip-item-status');
                    if (statusEl) {
                        statusEl.innerHTML = DS.PostCreation._createSuccessLinks(data, 'success');
                    }
                    
                    // Hide action buttons
                    card.querySelectorAll('.aip-btn').forEach(btn => {
                        btn.style.display = 'none';
                    });
                    
                    if (onSuccess) onSuccess(data);
                },
                onError: function(error) {
                    const statusEl = card.querySelector('.aip-item-status');
                    if (statusEl) {
                        statusEl.textContent = `❌ ${error.message}`;
                    }
                }
            });
        },
        
        /**
         * Create post with AI
         * @param {Object} options - Options
         * @param {Object} options.itemData - Item data
         * @param {number} options.sourceId - Source ID
         * @param {number} options.promptId - Prompt ID
         * @param {HTMLElement} options.button - Button element
         * @param {HTMLElement} options.card - Card element
         * @param {Function} options.onSuccess - Success callback
         */
        createWithAI: function(options = {}) {
            const { itemData, sourceId, promptId, button, card, onSuccess = null } = options;
            
            return DS.Ajax.request({
                action: 'ci9aip_create_ai_post',
                data: {
                    source_id: sourceId,
                    prompt_id: promptId,
                    item_data: JSON.stringify(itemData),
                    _wpnonce: window.ci9aip_nonces?.create_ai_post || ''
                },
                button: button,
                target: card,
                loadingText: window.ci9aip_i18n?.processing_ai || 'Processing with AI...',
                onSuccess: function(data) {
                    DS.Card.setState(card, 'ai');
                    
                    const statusEl = card.querySelector('.aip-item-status');
                    if (statusEl) {
                        statusEl.innerHTML = DS.PostCreation._createSuccessLinks(data, 'ai');
                    }
                    
                    // Hide action buttons
                    card.querySelectorAll('.aip-btn').forEach(btn => {
                        btn.style.display = 'none';
                    });
                    
                    if (onSuccess) onSuccess(data);
                },
                onError: function(error) {
                    const statusEl = card.querySelector('.aip-item-status');
                    if (statusEl) {
                        statusEl.textContent = `❌ ${error.message}`;
                    }
                }
            });
        },
        
        /**
         * Create success links HTML
         * @private
         */
        _createSuccessLinks: function(data, type) {
            const icon = type === 'ai' ? '✨' : '✅';
            const message = type === 'ai' ? 
                (window.ci9aip_i18n?.ai_post_created || 'AI Post created!') :
                (window.ci9aip_i18n?.post_created || 'Post created!');
            
            return `
                <div class="aip-flex aip-flex--center aip-mt-2">
                    <span class="aip-status aip-status--${type}">${icon} ${message}</span>
                    <a href="${data.edit_url}" target="_blank" class="aip-btn aip-btn--sm aip-btn--secondary">
                        ✏️ ${window.ci9aip_i18n?.edit || 'Edit'}
                    </a>
                    <a href="${data.view_url}" target="_blank" class="aip-btn aip-btn--sm aip-btn--secondary">
                        👁️ ${window.ci9aip_i18n?.view || 'View'}
                    </a>
                </div>
            `;
        }
    };
    
    /* ============================================
       INITIALIZATION
       ============================================ */
    
    DS.init = function() {
        // Initialize selection components
        DS.Selection.init('.aip-source-types-section');
        
        // Add global event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize any components that need DOM ready
            console.log('ci9aip Design System initialized');
        });
    };
    
    // Auto-initialize
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', DS.init);
    } else {
        DS.init();
    }
    
})(window, document);
