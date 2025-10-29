<?php
/**
 * RCA Multi-Step Wizard – Pure HTML (no Forminator needed for core logic)
 * All fields follow PDF schemas exactly.
 */

if (!defined('ABSPATH')) exit;

function rca_render_form() {
    if (!session_id()) session_start();

    // Reset on first load
    if (!isset($_GET['reset'])) {
        rca_clear_order();
    }
    ?>
    <div class="rca-wizard-container">
        <div class="rca-progress">
            <div class="rca-progress-bar" style="width:0%"></div>
        </div>

        <form id="rca-main-form" novalidate>
            <!-- ==================== STEP 1: OWNER / USER ==================== -->
            <div class="rca-step active" data-step="1">
                <h2>1. Proprietar / Utilizator</h2>

                <div class="rca-grid">
                    <!-- Legal Type -->
                    <div>
                        <label>Tip persoană</label>
                        <select name="owner_legalType" required>
                            <option value="PF">Persoană Fizică</option>
                            <option value="PJ">Persoană Juridică</option>
                        </select>
                    </div>

                    <!-- PF Fields -->
                    <div class="pf-fields">
                        <input type="text" name="owner_firstName" placeholder="Prenume" required>
                        <input type="text" name="owner_lastName" placeholder="Nume" required>
                        <input type="text" name="owner_cif" placeholder="CNP" pattern="\d{13}" required>
                        <select name="owner_idType" required>
                            <option value="CI">CI</option>
                            <option value="PASSPORT">Pașaport</option>
                        </select>
                        <input type="text" name="owner_idSerial" placeholder="Serie" required>
                        <input type="text" name="owner_idNumber" placeholder="Număr" required>
                        <input type="date" name="owner_idExpirationDate">
                        <input type="date" name="owner_driverLicenceDate">
                    </div>

                    <!-- PJ Fields -->
                    <div class="pj-fields" style="display:none;">
                        <input type="text" name="owner_companyName" placeholder="Denumire firmă">
                        <input type="text" name="owner_registrationNumber" placeholder="Nr. Reg. Com.">
                        <input type="text" name="owner_caenCode" placeholder="Cod CAEN">
                        <input type="number" name="owner_companyTypeId" placeholder="Tip societate ID">
                        <input type="text" name="owner_cif" placeholder="CUI" pattern="\d{8,10}">
                    </div>

                    <input type="email" name="owner_email" placeholder="Email" required>
                    <input type="tel" name="owner_phoneNumber" placeholder="Telefon" required>

                    <!-- Leasing -->
                    <label><input type="checkbox" name="isLeasing"> Vehicul în leasing</label>
                    <div class="leasing-fields" style="display:none;">
                        <select name="leasing_company_id"></select>
                    </div>
                </div>

                <button type="button" class="rca-next">Următorul →</button>
            </div>

            <!-- ==================== STEP 2: ADDRESS ==================== -->
            <div class="rca-step" data-step="2">
                <h2>2. Adresa</h2>
                <select name="address_countryId" required></select>
                <select name="address_countyId" required></select>
                <select name="address_cityId" required></select>
                <input type="text" name="address_postalCode" placeholder="Cod poștal">
                <select name="address_streetTypeId"></select>
                <input type="text" name="address_streetName" placeholder="Nume stradă" required>
                <input type="text" name="address_streetNumber" placeholder="Număr" required>
                <input type="text" name="address_building" placeholder="Bloc">
                <input type="text" name="address_entrance" placeholder="Scara">
                <input type="text" name="address_apartment" placeholder="Apartament">
                <select name="address_floorId"></select>
                <select name="address_addressType" required>
                    <option value="HOME">Domiciliu</option>
                    <option value="MAILING">Corespondență</option>
                </select>

                <button type="button" class="rca-prev">← Înapoi</button>
                <button type="button" class="rca-next">Următorul →</button>
            </div>

            <!-- ==================== STEP 3: VEHICLE ==================== -->
            <div class="rca-step" data-step="3">
                <h2>3. Vehicul</h2>
                <input type="text" name="vehicle_vin" placeholder="VIN (Serie șasiu)" maxlength="17" required>
                <button type="button" id="vin-search">Caută în DRPCIV</button>

                <div id="vehicle-auto-filled" style="display:none;">
                    <input type="text" name="vehicle_plateNo" placeholder="Nr. înmatriculare">
                    <input type="number" name="vehicle_productionYear" placeholder="An fabricație">
                    <select name="vehicle_makeId"></select>
                    <input type="text" name="vehicle_commercialName" placeholder="Model">
                    <select name="vehicle_vehicleCategoryId"></select>
                    <select name="vehicle_vehicleSubCategoryId"></select>
                    <select name="vehicle_fuelTypeId"></select>
                    <input type="number" name="vehicle_engineCapacity" placeholder="Capacitate (cmc)">
                    <input type="number" name="vehicle_enginePowerKw" placeholder="Putere (kW)">
                    <input type="number" name="vehicle_seatsNumber" placeholder="Locuri">
                    <input type="number" name="vehicle_maxWeight" placeholder="Greutate maximă">
                    <select name="vehicle_registrationTypeId"></select>
                    <select name="vehicle_activityTypeId"></select>
                    <input type="date" name="vehicle_firstRegistration">
                    <input type="date" name="vehicle_itpExpiration">
                    <input type="date" name="vehicle_vignetteExpiration">
                    <input type="text" name="vehicle_civ" placeholder="CIV">
                    <input type="number" name="vehicle_kilometersNumber" placeholder="Km parcurși (Grawe)">
                </div>

                <button type="button" class="rca-prev">← Înapoi</button>
                <button type="button" class="rca-next">Următorul →</button>
            </div>

            <!-- ==================== STEP 4: PRODUCTS ==================== -->
            <div class="rca-step" data-step="4">
                <h2>4. Produse RCA</h2>
                <div id="rca-products-list"></div>

                <h3>Produse suplimentare</h3>
                <div id="additional-products-list"></div>

                <input type="date" name="policyStartDate" required>
                <label><input type="checkbox" name="period_6"> 6 luni</label>
                <label><input type="checkbox" name="period_12"> 12 luni</label>

                <button type="button" class="rca-prev">← Înapoi</button>
                <button type="button" class="rca-next">Generează oferte →</button>
            </div>

            <!-- ==================== STEP 5: OFFERS ==================== -->
            <div class="rca-step" data-step="5">
                <h2>5. Compară ofertele</h2>
                <table id="offers-table" class="rca-table">
                    <thead>
                        <tr>
                            <th>Asigurator</th>
                            <th>6 luni</th>
                            <th>12 luni</th>
                            <th>DS</th>
                            <th>Rate</th>
                            <th>Acțiuni</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>

                <button type="button" class="rca-prev">← Înapoi</button>
            </div>

            <!-- ==================== STEP 6: PAYMENT ==================== -->
            <div class="rca-step" data-step="6">
                <h2>6. Plată & Emitere</h2>
                <div id="payment-summary"></div>
                <button type="button" id="pay-now">Plătește cu cardul</button>

                <button type="button" class="rca-prev">← Înapoi</button>
            </div>

            <!-- ==================== GDPR & TERMS ==================== -->
            <div class="rca-gdpr">
                <label>
                    <input type="checkbox" id="gdpr_consent" required>
                    Am citit și accept
                    <a href="<?= get_privacy_policy_url(); ?>" target="_blank">Politica de Confidențialitate</a>
                    și
                    <a href="<?= get_permalink(get_page_by_path('terms-rca')); ?>" target="_blank">Termenii RCA</a>
                </label>
            </div>
        </form>
    </div>
    <?php
}