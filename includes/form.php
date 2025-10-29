<?php
function rca_render_form() {
    // Session start
    if (!session_id()) session_start();
    ?>
    <div id="rca-wizard" class="rca-wizard">
        <div class="progress-bar"><div class="progress" style="width:0%"></div></div>
        <form id="rca-form">
            <!-- Step 1: Owner/User -->
            <div class="step active" data-step="1">
                <h2>Proprietar / Utilizator</h2>
                <select name="legal_type"><option>PF</option><option>PJ</option></select>
                <!-- Fields: name, CIF/CNP, etc. + Leasing fetch -->
                <button type="button" onclick="rca_next()">Următor</button>
            </div>
            <!-- Step 2: Address (dynamic dropdowns) -->
            <!-- Step 3: Vehicle (VIN search auto-fill) -->
            <!-- Step 4: Products -->
            <!-- Step 5: Offers Table -->
            <table class="offers-table">
                <tr><th>Asigurator</th><th>Preț 6l</th><th>Preț 12l</th><th>DS</th><th>Select</th></tr>
            </table>
            <!-- Step 6: Payment -->
        </form>
        <!-- GDPR -->
        <label><input type="checkbox" id="gdpr_consent" required> Accept <a href="[privacy]">Politica de Confidențialitate</a> & <a href="[terms]">Termeni</a></label>
    </div>
    <?php
}