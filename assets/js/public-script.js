/**
 * TyrePress Suite — Public JavaScript
 *
 * @package TyrePressSuite
 */

(function () {
    'use strict';

    /* ========================================================
       AI RECOMMENDATION ENGINE
       ======================================================== */
    var aiForm = document.getElementById('tp-ai-finder-form');
    if (aiForm) {
        aiForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var submitBtn = document.getElementById('tp-ai-submit');
            var resultsContainer = document.getElementById('tp-ai-results');
            var productsContainer = document.getElementById('tp-ai-products');
            var summaryEl = document.getElementById('tp-ai-summary');

            var originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="tp-ai-loading__spinner" style="width:16px;height:16px;border-width:2px;display:inline-block;vertical-align:middle;margin-right:8px;"></span> Analyzing...';

            resultsContainer.classList.remove('tp-hidden');
            productsContainer.innerHTML = '<div class="tp-ai-loading"><div class="tp-ai-loading__spinner"></div><p class="tp-ai-loading__text">Our AI is finding the best tyres for you...</p></div>';
            summaryEl.textContent = '';

            var formData = new FormData(aiForm);
            formData.append('action', 'tp_ai_recommend');
            formData.append('nonce', (typeof tpSuite !== 'undefined') ? tpSuite.nonce : '');

            fetch((typeof tpSuite !== 'undefined') ? tpSuite.ajaxUrl : '/wp-admin/admin-ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (r.success && r.data.recommendations && r.data.recommendations.length > 0) {
                    summaryEl.textContent = r.data.summary || '';
                    productsContainer.innerHTML = '';

                    r.data.recommendations.forEach(function (rec) {
                        var card = document.createElement('div');
                        card.className = 'tp-ai-product-card';
                        card.innerHTML =
                            '<div class="tp-ai-product-card__image">' +
                                (rec.image ? '<img src="' + rec.image + '" alt="' + rec.name + '" loading="lazy">' : '<div style="padding:40px;text-align:center;color:#666;">No image</div>') +
                            '</div>' +
                            '<div class="tp-ai-product-card__body">' +
                                '<div class="tp-ai-product-card__name">' + rec.name + '</div>' +
                                (rec.reason ? '<div class="tp-ai-product-card__reason">' + rec.reason + '</div>' : '') +
                                '<div class="tp-ai-product-card__price">' +
                                    (rec.price ? '₹' + Number(rec.price).toLocaleString() : 'Price on request') +
                                    (rec.emi ? ' <span style="font-family:DM Sans,sans-serif;font-size:0.7rem;color:#00c2ff;font-weight:600;">' + rec.emi + '</span>' : '') +
                                '</div>' +
                                (rec.rating ? '<div style="color:#f59e0b;font-size:0.8rem;margin-bottom:10px;">' + '★'.repeat(Math.round(rec.rating)) + ' (' + rec.rating + ')</div>' : '') +
                                '<div class="tp-ai-product-card__actions">' +
                                    '<a href="' + rec.url + '" class="tp-ai-product-card__btn tp-ai-product-card__btn--primary">View Details</a>' +
                                    '<a href="' + rec.url + '?add-to-cart=' + rec.id + '" class="tp-ai-product-card__btn tp-ai-product-card__btn--secondary" data-product_id="' + rec.id + '">Add to Cart</a>' +
                                '</div>' +
                            '</div>';
                        productsContainer.appendChild(card);
                    });

                    if (typeof TpToast !== 'undefined') {
                        TpToast.show('Found ' + r.data.recommendations.length + ' recommendations!', 'success');
                    }
                } else {
                    productsContainer.innerHTML = '<div class="tp-text-center" style="padding:40px;"><p style="color:#6a6560;">No recommendations found. Try adjusting your preferences.</p></div>';
                }
            })
            .catch(function () {
                productsContainer.innerHTML = '<div class="tp-text-center" style="padding:40px;"><p style="color:#ef4444;">Something went wrong. Please try again.</p></div>';
            })
            .finally(function () {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    }

    /* ========================================================
       WHATSAPP CHAT BOX
       ======================================================== */
    var waFloat = document.querySelector('.tp-whatsapp-float');
    if (waFloat) {
        // Create chat box
        var chatBox = document.createElement('div');
        chatBox.className = 'tp-whatsapp-chat-box';
        chatBox.innerHTML =
            '<div class="tp-whatsapp-chat-box__header">Chat with us on WhatsApp</div>' +
            '<div class="tp-whatsapp-chat-box__body">' +
                '<textarea placeholder="Type your message...">Hi! I need help with tyres.</textarea>' +
                '<button class="tp-whatsapp-chat-box__send">Send Message</button>' +
            '</div>';
        document.body.appendChild(chatBox);

        var isOpen = false;

        waFloat.addEventListener('click', function (e) {
            e.preventDefault();
            isOpen = !isOpen;
            chatBox.classList.toggle('tp-whatsapp-chat-box--open', isOpen);
        });

        chatBox.querySelector('.tp-whatsapp-chat-box__send').addEventListener('click', function () {
            var msg = chatBox.querySelector('textarea').value.trim();
            if (!msg) return;

            var href = waFloat.href;
            var separator = href.indexOf('?') > -1 ? '&' : '?';
            window.open(href + separator + 'text=' + encodeURIComponent(msg), '_blank');
            isOpen = false;
            chatBox.classList.remove('tp-whatsapp-chat-box--open');
        });

        // Close on outside click
        document.addEventListener('click', function (e) {
            if (isOpen && !chatBox.contains(e.target) && e.target !== waFloat) {
                isOpen = false;
                chatBox.classList.remove('tp-whatsapp-chat-box--open');
            }
        });
    }

    /* ========================================================
       GARAGE FILTER (by city/service)
       ======================================================== */
    var garageFilter = document.getElementById('tp-garage-filter');
    if (garageFilter) {
        var citySelect = garageFilter.querySelector('[name="city"]');
        var serviceSelect = garageFilter.querySelector('[name="service"]');

        function filterGarages() {
            var city = citySelect ? citySelect.value.toLowerCase() : '';
            var service = serviceSelect ? serviceSelect.value.toLowerCase() : '';

            document.querySelectorAll('.tp-garage-card').forEach(function (card) {
                var cardCity = (card.dataset.city || '').toLowerCase();
                var cardServices = (card.dataset.services || '').toLowerCase();

                var cityMatch = !city || cardCity.indexOf(city) > -1;
                var serviceMatch = !service || cardServices.indexOf(service) > -1;

                card.style.display = (cityMatch && serviceMatch) ? '' : 'none';
            });
        }

        if (citySelect) citySelect.addEventListener('change', filterGarages);
        if (serviceSelect) serviceSelect.addEventListener('change', filterGarages);
    }

    /* ========================================================
       BOOKING FORM — PREFILL FROM URL PARAMS
       ======================================================== */
    var urlParams = new URLSearchParams(window.location.search);
    var productId = urlParams.get('product');
    if (productId) {
        var productField = document.querySelector('[name="product_id"]');
        if (productField) productField.value = productId;

        var garageField = urlParams.get('garage');
        if (garageField) {
            var garageSelect = document.querySelector('[name="garage_id"]');
            if (garageSelect) garageSelect.value = garageField;
        }
    }

})();
