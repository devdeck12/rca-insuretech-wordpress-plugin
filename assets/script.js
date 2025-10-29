/**
 * RCA InsureTech – Frontend Wizard Logic
 * Multi-step form, API calls, VIN search, offers, payment.
 */

jQuery(document).ready(function($) {
    'use strict';

    const $form = $('#rca-main-form');
    const $steps = $('.rca-step');
    const $progress = $('.rca-progress-bar');
    let currentStep = 1;
    let orderHash = '';
    let orderId = 0;

    // =================================================================
    // 1. STEP NAVIGATION
    // =================================================================
    $('.rca-next').on('click', function() {
        if (validateStep(currentStep)) {
            goToStep(currentStep + 1);
        }
    });

    $('.rca-prev').on('click', function() {
        goToStep(currentStep - 1);
    });

    function goToStep(step) {
        if (step < 1 || step > 6) return;
        $steps.removeClass('active').eq(step - 1).addClass('active');
        currentStep = step;
        $progress.css('width', (step / 6) * 100 + '%');
        if (step === 4) loadProducts();
        if (step === 5) generateOffers();
    }

    function validateStep(step) {
        let valid = true;
        const $step = $steps.eq(step - 1);

        // GDPR consent on last step
        if (step === 6 && !$('#gdpr_consent').is(':checked')) {
            alert('Trebuie să acceptați Politica de Confidențialitate și Termenii.');
            return false;
        }

        $step.find('input[required], select[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('error');
                valid = false;
            } else {
                $(this).removeClass('error');
            }
        });

        if (!valid) {
            alert('Completați toate câmpurile obligatorii.');
        }

        return valid;
    }

    // =================================================================
    // 2. DYNAMIC FIELDS (PF/PJ, Leasing, Address)
    // =================================================================
    $('select[name="owner_legalType"]').on('change', function() {
        const type = $(this).val();
        $('.pf-fields').toggle(type === 'PF');
        $('.pj-fields').toggle(type === 'PJ');
    });

    $('input[name="isLeasing"]').on('change', function() {
        $('.leasing-fields').toggle($(this).is(':checked'));
        if ($(this).is(':checked')) loadLeasingCompanies();
    });

    // Address cascading
    $('select[name="address_countryId"]').on('change', function() {
        const countryId = $(this).val();
        if (countryId == 185) { // Romania
            loadCounties();
        } else {
            $('select[name="address_countyId"], select[name="address_cityId"]').empty().append('<option value="">-</option>');
        }
    });

    $('select[name="address_countyId"]').on('change', function() {
        const countyId = $(this).val();
        if (countyId) loadCities(countyId);
    });

    $('select[name="address_cityId"]').on('change', function() {
        const cityId = $(this).val();
        const street = $('input[name="address_streetName"]').val();
        if (cityId && street && street.length >= 3) loadPostalCodes(cityId, street);
    });

    $('input[name="address_streetName"]').on('input', function() {
        const cityId = $('select[name="address_cityId"]').val();
        const street = $(this).val();
        if (cityId && street && street.length >= 3) {
            clearTimeout(window.streetTimer);
            window.streetTimer = setTimeout(() => loadPostalCodes(cityId, street), 500);
        }
    });

    // =================================================================
    // 3. VIN SEARCH (DRPCIV)
    // =================================================================
    $('#vin-search').on('click', function() {
        const vin = $('input[name="vehicle_vin"]').val().trim().toUpperCase();
        if (!vin || vin.length < 17) {
            alert('Introduceți un VIN valid (17 caractere).');
            return;
        }

        apiCall('online/vehicles?VIN=' + vin, {}, function(data) {
            if (data.length === 0) {
                alert('Vehicul negăsit în DRPCIV. Completați manual.');
                return;
            }

            const v = data[0];
            fillVehicleFields(v);
            $('#vehicle-auto-filled').show();
        });
    });

    function fillVehicleFields(v) {
        Object.keys(v).forEach(key => {
            const $field = $(`input[name="vehicle_${key}"], select[name="vehicle_${key}"]`);
            if ($field.length) {
                if ($field.is('select')) {
                    $field.val(v[key]);
                } else {
                    $field.val(v[key] || '');
                }
            }
        });
    }

    // =================================================================
    // 4. LOAD HELPER DATA
    // =================================================================
    function loadCountries() {
        apiCall('online/address/utils/countries', {}, function(data) {
            const $select = $('select[name="address_countryId"]');
            data.forEach(c => $select.append(`<option value="${c.id}">${c.name}</option>`));
            $select.val(185); // Romania default
            loadCounties();
        });
    }

    function loadCounties() {
        apiCall('online/address/utils/counties', {}, function(data) {
            const $select = $('select[name="address_countyId"]');
            data.forEach(c => {
                const label = c.name + (c.code.startsWith('B') ? ` - Sectorul ${c.code.slice(1)}` : '');
                $select.append(`<option value="${c.id}">${label}</option>`);
            });
        });
    }

    function loadCities(countyId) {
        apiCall(`online/address/utils/cities?countyId=${countyId}`, {}, function(data) {
            const $select = $('select[name="address_cityId"]');
            $select.empty().append('<option value="">Alege orașul</option>');
            data.forEach(c => $select.append(`<option value="${c.id}">${c.name}</option>`));
        });
    }

    function loadPostalCodes(cityId, streetName) {
        apiCall(`online/address/utils/postalCodes/find?streetName=${encodeURIComponent(streetName)}&cityId=${cityId}`, {}, function(data) {
            if (data.length > 0) {
                const pc = data[0];
                $('input[name="address_postalCode"]').val(pc.postalCode);
                $('select[name="address_streetTypeId"]').val(pc.streetTypeId);
            }
        });
    }

    function loadLeasingCompanies() {
        apiCall('online/offers/rca/companies/leasing', {}, function(data) {
            const $select = $('select[name="leasing_company_id"]');
            data.forEach(c => $select.append(`<option value="${c.id}">${c.companyName}</option>`));
        });
    }

    // Load on start
    loadCountries();
    loadSelect('online/vehicles/makes', 'select[name="vehicle_makeId"]');
    loadSelect('online/vehicles/categories', 'select[name="vehicle_vehicleCategoryId"]');
    loadSelect('online/vehicles/fueltypes', 'select[name="vehicle_fuelTypeId"]');
    loadSelect('online/vehicles/registrationtypes', 'select[name="vehicle_registrationTypeId"]');
    loadSelect('online/vehicles/activitytypes', 'select[name="vehicle_activityTypeId"]');

    function loadSelect(endpoint, selector) {
        apiCall(endpoint, {}, function(data) {
            const $select = $(selector);
            data.forEach(item => $select.append(`<option value="${item.id}">${item.name}</option>`));
        });
    }

    // =================================================================
    // 5. LOAD PRODUCTS
    // =================================================================
    function loadProducts() {
        apiCall('online/products/rca', {}, function(data) {
            const $list = $('#rca-products-list');
            $list.empty();
            data.forEach(p => {
                $list.append(`
                    <label><input type="checkbox" name="rca_product" value="${p.id}">
                        <img src="${p.vendorDetails.linkLogo}" width="40" alt="${p.vendorDetails.name}">
                        ${p.productName} (${p.insuranceClass})
                    </label><br>
                `);
            });
        });

        apiCall('online/products/rca/additionals', {}, function(data) {
            const $list = $('#additional-products-list');
            $list.empty();
            data.forEach(p => {
                $list.append(`
                    <label><input type="checkbox" name="additional_product" value="${p.id}">
                        ${p.productName}
                    </label><br>
                `);
            });
        });
    }

    // =================================================================
    // 6. CREATE ORDER + GENERATE OFFERS
    // =================================================================
    window.generateOffers = function() {
        const payload = buildOrderPayload();
        if (!payload) return;

        apiCall('online/offers/rca/order/v2', payload, function(data) {
            orderId = data.id;
            orderHash = data.orderHash;
            sessionStorage.setItem('rca_order_hash', orderHash);

            const offerPayload = {
                orderId: orderId,
                policyStartDate: $('input[name="policyStartDate"]').val(),
                periodMonths: getSelectedPeriods(),
                rcaUserId: data.rcaUserId,
                rcaOwnerId: data.rcaOwnerId,
                isLeasing: $('input[name="isLeasing"]').is(':checked'),
                driversDetails: buildDrivers(),
                vehicleId: data.vehicleId,
                rcaProductRequests: getSelectedRcaProducts()
            };

            // Generate RCA offers
            apiCall('online/offers/rca', offerPayload, orderHash, function(offers) {
                renderOffersTable(offers.offers);
            });

            // Generate additional offers
            const addPayload = {
                orderId: orderId,
                policyStartDate: $('input[name="policyStartDate"]').val(),
                periodMonths: getSelectedPeriods(),
                isLeasing: $('input[name="isLeasing"]').is(':checked'),
                additionalProductRequest: getSelectedAdditional()
            };
            if (addPayload.additionalProductRequest) {
                apiCall('online/offers/rca/additionals', addPayload, orderHash, function(addOffers) {
                    window.additionalOffers = addOffers;
                });
            }
        });
    };

    function getSelectedPeriods() {
        const periods = [];
        if ($('input[name="period_6"]').is(':checked')) periods.push('6');
        if ($('input[name="period_12"]').is(':checked')) periods.push('12');
        return periods;
    }

    function getSelectedRcaProducts() {
        return $('input[name="rca_product"]:checked').map(function() {
            return { productId: this.value };
        }).get();
    }

    function getSelectedAdditional() {
        const id = $('input[name="additional_product"]:checked').val();
        return id ? { productId: parseInt(id) } : null;
    }

    function buildDrivers() {
        return [{
            firstName: $('input[name="owner_firstName"]').val(),
            lastName: $('input[name="owner_lastName"]').val(),
            idType: $('select[name="owner_idType"]').val(),
            idNumber: $('input[name="owner_idNumber"]').val(),
            cnp: $('input[name="owner_cif"]').val()
        }];
    }

    // =================================================================
    // 7. RENDER OFFERS TABLE
    // =================================================================
    function renderOffersTable(offers) {
        const $tbody = $('#offers-table tbody');
        $tbody.empty();

        offers.forEach(offer => {
            const od = offer.offerDetails;
            const row = `
                <tr>
                    <td><img src="${offer.productDetails.vendorDetails.linkLogo}" width="30"> ${offer.productDetails.vendorDetails.commercialName}</td>
                    <td>${od.policyPremium} ${od.currency}</td>
                    <td>${od.policyPremiumWithDirectSettlement} ${od.currency}</td>
                    <td>${od.withDirectSettlement ? 'Da' : 'Nu'}</td>
                    <td>${od.installments.length} rate</td>
                    <td>
                        <button class="select-offer" data-offer-id="${offer.offerId}">Alege</button>
                    </td>
                </tr>
            `;
            $tbody.append(row);
        });

        $('.select-offer').on('click', function() {
            const offerId = $(this).data('offer-id');
            goToStep(6);
            loadPaymentSummary(offerId);
        });
    }

    // =================================================================
    // 8. PAYMENT
    // =================================================================
    function loadPaymentSummary(offerId) {
        $('#payment-summary').html(`
            <p><strong>Ofertă selectată:</strong> #${offerId}</p>
            <p>Veți fi redirecționat către pagina de plată securizată.</p>
        `);

        $('#pay-now').off().on('click', function() {
            const payload = {
                offerId: offerId,
                additionalProductsOfferIds: window.additionalOffers ? window.additionalOffers.map(a => a.id) : [],
                redirectURL: rca_ajax.home_url + 'rca-callback'
            };

            apiCall('online/offers/payment', payload, orderHash, function(url) {
                if (url) {
                    window.location.href = url;
                } else {
                    alert('Eroare la generarea link-ului de plată.');
                }
            });
        });
    }

    // =================================================================
    // 9. API CALL WRAPPER
    // =================================================================
    function apiCall(endpoint, payload, orderHashParam, successCallback) {
        const orderHashToSend = orderHashParam || orderHash || sessionStorage.getItem('rca_order_hash') || '';

        $.post({
            url: rca_ajax.ajaxurl,
            data: {
                action: 'rca_api_call',
                endpoint: endpoint,
                payload: payload,
                order_hash: orderHashToSend,
                nonce: rca_ajax.nonce
            },
            beforeSend: () => $('body').css('cursor', 'wait'),
            success: function(res) {
                if (res.success) {
                    if (successCallback) successCallback(res.data);
                } else {
                    alert(res.data.message || 'Eroare API');
                }
            },
            error: () => alert('Eroare de rețea.'),
            complete: () => $('body').css('cursor', 'default')
        });
    }

    // =================================================================
    // 10. BUILD ORDER PAYLOAD
    // =================================================================
    function buildOrderPayload() {
        const owner = {
            legalType: $('select[name="owner_legalType"]').val(),
            email: $('input[name="owner_email"]').val(),
            phoneNumber: $('input[name="owner_phoneNumber"]').val(),
            address: buildAddress()
        };

        if (owner.legalType === 'PF') {
            owner.firstName = $('input[name="owner_firstName"]').val();
            owner.lastName = $('input[name="owner_lastName"]').val();
            owner.cif = $('input[name="owner_cif"]').val();
            owner.idType = $('select[name="owner_idType"]').val();
            owner.idSerial = $('input[name="owner_idSerial"]').val();
            owner.idNumber = $('input[name="owner_idNumber"]').val();
            owner.idExpirationDate = $('input[name="owner_idExpirationDate"]').val() || null;
            owner.driverLicenceDate = $('input[name="owner_driverLicenceDate"]').val() || null;
        } else {
            owner.companyName = $('input[name="owner_companyName"]').val();
            owner.registrationNumber = $('input[name="owner_registrationNumber"]').val();
            owner.caenCode = $('input[name="owner_caenCode"]').val() || null;
            owner.companyTypeId = $('input[name="owner_companyTypeId"]').val() || null;
            owner.cif = $('input[name="owner_cif"]').val();
        }

        const vehicle = {
            vin: $('input[name="vehicle_vin"]').val(),
            plateNo: $('input[name="vehicle_plateNo"]').val(),
            productionYear: $('input[name="vehicle_productionYear"]').val() || '',
            makeId: $('select[name="vehicle_makeId"]').val() || null,
            commercialName: $('input[name="vehicle_commercialName"]').val(),
            vehicleCategoryId: $('select[name="vehicle_vehicleCategoryId"]').val() || null,
            vehicleSubCategoryId: $('select[name="vehicle_vehicleSubCategoryId"]').val() || null,
            fuelTypeId: $('select[name="vehicle_fuelTypeId"]').val() || null,
            engineCapacity: $('input[name="vehicle_engineCapacity"]').val() || '',
            enginePowerKw: $('input[name="vehicle_enginePowerKw"]').val() || '',
            seatsNumber: $('input[name="vehicle_seatsNumber"]').val() || '',
            maxWeight: $('input[name="vehicle_maxWeight"]').val() || '',
            registrationTypeId: $('select[name="vehicle_registrationTypeId"]').val() || null,
            activityTypeId: $('select[name="vehicle_activityTypeId"]').val() || null,
            firstRegistration: $('input[name="vehicle_firstRegistration"]').val() || null,
            itpExpiration: $('input[name="vehicle_itpExpiration"]').val() || null,
            vignetteExpiration: $('input[name="vehicle_vignetteExpiration"]').val() || null,
            civ: $('input[name="vehicle_civ"]').val(),
            kilometersNumber: $('input[name="vehicle_kilometersNumber"]').val() || ''
        };

        return {
            rcaOwnerDetails: owner,
            rcaUserDetails: owner, // same for now
            vehicleDetails: vehicle
        };
    }

    function buildAddress() {
        return {
            countryId: $('select[name="address_countryId"]').val() || null,
            countyId: $('select[name="address_countyId"]').val() || null,
            cityId: $('select[name="address_cityId"]').val() || null,
            postalCode: $('input[name="address_postalCode"]').val(),
            streetTypeId: $('select[name="address_streetTypeId"]').val() || null,
            floorId: $('select[name="address_floorId"]').val() || null,
            addressType: $('select[name="address_addressType"]').val(),
            foreignCountyName: null,
            foreignCityName: null,
            streetName: $('input[name="address_streetName"]').val(),
            streetNumber: $('input[name="address_streetNumber"]').val(),
            building: $('input[name="address_building"]').val(),
            entrance: $('input[name="address_entrance"]').val(),
            apartment: $('input[name="address_apartment"]').val()
        };
    }

    // =================================================================
    // 11. INIT
    // =================================================================
    loadCountries();
    if (sessionStorage.getItem('rca_order_hash')) {
        orderHash = sessionStorage.getItem('rca_order_hash');
    }
});