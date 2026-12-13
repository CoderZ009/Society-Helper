<?php
session_start();
session_destroy();
?>
<script>
// Clear all localStorage tokens
localStorage.removeItem('auth_customer');
localStorage.removeItem('auth_delivery_partner');
localStorage.removeItem('auth_society_admin');
localStorage.removeItem('auth_shop');
window.location.href = 'index.php';
</script>