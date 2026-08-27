    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 mt-16 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center text-slate-950 font-bold">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <span class="font-bold text-lg text-white">NovaShop</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Lightweight E-Commerce Web Application built specifically for security analysis, penetration testing labs, and web vulnerability demonstrations.
                    </p>
                </div>
                <div>
                    <h4 class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-3">Quick Navigation</h4>
                    <ul class="space-y-2 text-xs text-slate-400">
                        <li><a href="/index.php" class="hover:text-emerald-400 transition-colors">Catalog Store</a></li>
                        <li><a href="/cart.php" class="hover:text-emerald-400 transition-colors">Shopping Cart</a></li>
                        <li><a href="/wallet.php" class="hover:text-emerald-400 transition-colors">In-App Wallet</a></li>
                        <li><a href="/orders.php" class="hover:text-emerald-400 transition-colors">Order History</a></li>
                    </ul>
                </div>
               
                <div>
                    <h4 class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-3">Lab Disclaimer</h4>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        For educational and security research testing purposes only in authorized sandbox/lab environments.
                    </p>
                </div>
            </div>
            <div class="border-t border-slate-800/80 pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500">
                <p>&copy; <?= date('Y') ?> NovaShop Security Lab. All rights reserved.</p>
                <div class="flex gap-4 mt-2 sm:mt-0 font-mono text-[11px]">
                    <span>PHP <?= PHP_VERSION ?></span>
                    <span>MySQL / PDO Engine</span>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
