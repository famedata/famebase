<?php
/**
 * template-parts/footer.php - Commons Global Footer
 */
?>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand-tag">FameData Open Media Graph</div>
        <p class="footer-copy">&copy; <?= date('Y') ?> FameData Commons. All rights reserved.</p>
        
        <div class="flex gap-6">
            <a href="/terms-of-service/" class="text-[10px] font-bold text-slate-400 uppercase hover:text-blue-600 transition">Terms</a>
            <a href="/privacy/" class="text-[10px] font-bold text-slate-400 uppercase hover:text-blue-600 transition">Privacy</a>
            <a href="/api/" class="text-[10px] font-bold text-slate-400 uppercase hover:text-blue-600 transition">API Documentation</a>
        </div>
    </div>
</footer>

<?php 
// Include SEO Schema if it exists
$schema_path = ROOT_PATH . 'template-parts/footer-schema.php';
if (file_exists($schema_path)) {
    include_once $schema_path;
}
?>