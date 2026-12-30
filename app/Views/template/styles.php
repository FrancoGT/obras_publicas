<link rel="icon" type="image/png" href="<?= base_url('assets/images/favicon.png') ?>">
<link rel="stylesheet" href="<?= base_url('assets/orange/css/styles.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/orange/css/obras.css') ?>">
<script>
    // Aplicar el tema guardado antes de pintar la página
    try { document.documentElement.dataset.theme = localStorage.getItem('obras-tema') || 'light'; } catch (e) {}
</script>
<script src="<?= base_url('assets/orange/js/lucide.min.js') ?>" defer></script>
<script src="<?= base_url('assets/orange/js/obras.js') ?>" defer></script>
<script src="<?= base_url('assets/orange/js/modales.js') ?>" defer></script>
