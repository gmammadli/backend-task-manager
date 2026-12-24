</main>
    <footer>
        <div class="container footer-content">
            <p>&copy; <?= date('Y') ?> To-Do List Manager &middot; UFAZ Back-End Project</p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <?php foreach (($extraScripts ?? []) as $src): ?>
        <script src="<?= e($src) ?>"></script>
    <?php endforeach; ?>
    <script src="assets/js/app.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>