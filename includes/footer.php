</main>
<footer class="site-footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-5">
                <h2 class="h5 text-white mb-3">Esomba Logistique</h2>
                <p class="text-secondary mb-0">Des véhicules sélectionnés, des informations claires et un accompagnement simple pour votre prochain achat.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h3 class="h6 text-white mb-3">Découvrir</h3>
                <a class="footer-link" href="<?= h(app_url('/index.php')) ?>">Accueil</a>
                <a class="footer-link" href="<?= h(app_url('/catalogue.php')) ?>">Catalogue</a>
            </div>
            <div class="col-6 col-lg-3">
                <h3 class="h6 text-white mb-3">Votre espace</h3>
                <a class="footer-link" href="<?= h(app_url('/panier.php')) ?>">Panier</a>
                <a class="footer-link" href="<?= h(app_url('/profil.php')) ?>">Mon compte</a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 py-3">
            <span>&copy; <?= date('Y') ?> Esomba Logistique</span>
            <span>RDC · Service véhicules</span>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
