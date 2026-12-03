        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-[#E3E9E9] mt-auto py-6 px-4 sm:px-8 text-xs text-[#5A6B70]">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-[#1E5662]"></span>
                    <span class="font-semibold text-[#111C1F]">Kitab PD-Pontren Kemenag Jombang</span>
                </div>
                <div>
                    &copy; <?= date('Y') ?> Seksi PD-Pontren Kantor Kementerian Agama Kabupaten Jombang.
                </div>
            </div>
        </footer>
    </div>

    <?php 
    require_once __DIR__ . '/../../core/Toast.php';
    renderToast(); 
    ?>

    <!-- Sidebar Responsive Drawer JS Script -->
    <script>
        const openSidebarBtn = document.getElementById('openSidebarBtn');
        const closeSidebarBtn = document.getElementById('closeSidebarBtn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            if (sidebar && sidebarOverlay) {
                sidebar.classList.toggle('-translate-x-full');
                sidebarOverlay.classList.toggle('hidden');
            }
        }

        if (openSidebarBtn) openSidebarBtn.addEventListener('click', toggleSidebar);
        if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', toggleSidebar);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);
    </script>

</body>
</html>
