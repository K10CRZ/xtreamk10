    <!-- Bootstrap JS -->
    <script src="//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- DataTables JS -->
    <script src="//cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
    <script src="//cdn.datatables.net/2.0.7/js/dataTables.bootstrap5.min.js"></script>

    <!-- Menu Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggleBtn = document.querySelector('.menu-toggle-btn');
            const body = document.body;
            
            if (menuToggleBtn) {
                menuToggleBtn.addEventListener('click', function() {
                    body.classList.toggle('sidebar-expanded');
                });
            }

            // Submenu toggle functionality
            const submenuToggles = document.querySelectorAll('.submenu-toggle');
            submenuToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const parentLi = this.closest('.has-submenu');
                    const submenu = parentLi.querySelector('.submenu');
                    
                    if (submenu) {
                        parentLi.classList.toggle('open');
                        if (parentLi.classList.contains('open')) {
                            submenu.style.maxHeight = submenu.scrollHeight + 'px';
                        } else {
                            submenu.style.maxHeight = '0';
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>

