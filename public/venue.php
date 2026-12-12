
<?php include '../includes/header.php'; ?>

<?php

$latitude = (float) ($conference['latitude'] ?? 0);
$longitude = (float) ($conference['longitude'] ?? 0);

?>

<main class="section">

    <span class="section-label">LOCATION & DIRECTIONS</span>

    <h1>Conference Venue</h1>

    <p>
        Discover the location of TECHCONF 2027
        and plan your visit.
    </p>


    <div class="venue-container">

        <div class="venue-card">

            <h2>
                <?= e($conference['venue_name'] ?? 'Conference Venue') ?>
            </h2>

            <p>
                <strong>Address:</strong>
                <?= e($conference['address'] ?? 'Address not available') ?>
            </p>

            <p>
                <strong>Start Date:</strong>
                <?= !empty($conference['start_date'])
                    ? date('d/m/Y', strtotime($conference['start_date']))
                    : 'Not available' ?>
            </p>

            <p>
                <strong>End Date:</strong>
                <?= !empty($conference['end_date'])
                    ? date('d/m/Y', strtotime($conference['end_date']))
                    : 'Not available' ?>
            </p>

            <p>
                <strong>Theme:</strong>
                <?= e($conference['theme'] ?? '') ?>
            </p>

        </div>

    </div>


    <section class="venue-map-section">

        <h2>Find Us on the Map</h2>

        <?php if ($latitude != 0 && $longitude != 0): ?>

            <div
                id="venue-map"
                data-lat="<?= $latitude ?>"
                data-lng="<?= $longitude ?>"
            ></div>

        <?php else: ?>

            <p>Map location is currently unavailable.</p>

        <?php endif; ?>

    </section>

</main>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const mapElement = document.getElementById('venue-map');

    if (mapElement && typeof L !== 'undefined') {

        const lat = parseFloat(mapElement.dataset.lat);
        const lng = parseFloat(mapElement.dataset.lng);

        const map = L.map('venue-map').setView([lat, lng], 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.marker([lat, lng])
            .addTo(map)
            .bindPopup('TECHCONF 2027 - Conference Venue')
            .openPopup();

    }

});
</script>

<?php include '../includes/footer.php'; ?>