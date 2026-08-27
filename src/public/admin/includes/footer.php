        </main>
    </div>

    <!-- Admin Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500">
            <p>&copy; <?= date('Y') ?> NovaShop Security Lab Admin Suite.</p>
            <div class="font-mono text-[11px] mt-2 sm:mt-0">
                <span>Role: <?= sanitize($currentAdmin['role'] ?? 'superadmin') ?></span> | 
                <span>Engine: Vanilla PHP PDO</span>
            </div>
        </div>
    </footer>
</body>
</html>
