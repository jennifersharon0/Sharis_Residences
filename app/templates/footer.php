<?php
// app/templates/footer.php
?>

    </main>
    
    <footer>
        <p>&copy; <?php echo date("Y"); ?> SHARIS RESIDENCES. Tous droits réservés.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="<?php echo $base_url ?? '/Sharis_Residences'; ?>/public/js/script.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Ton observateur pour l'apparition des cartes (Génial !)
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1 
            });

            const cards = document.querySelectorAll('.appartement-card');
            
            cards.forEach((card, index) => {
                setTimeout(() => {
                    observer.observe(card);
                }, index * 100); 
            });
        });
    </script>

</body>
</html>