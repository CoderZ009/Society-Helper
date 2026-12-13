<!DOCTYPE html>
<html>
<head>
    <title>Society Delivery System - Your Community Marketplace</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="home-container">
        <h1>🏘️ Society Delivery System</h1>
        <p style="color: white; font-size: 1.2rem; margin-bottom: 3rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);">Your Complete Community Marketplace & Service Platform</p>
        
        <div class="login-options">
            <div class="option-card">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🏢</div>
                <h3>Society Admin</h3>
                <p>Manage your society's residents, helpers, and local vendors. Register new members and oversee community operations.</p>
                <a href="society-admin/login.php" class="btn">Admin Portal</a>
                <div style="margin-top: 1rem; font-size: 0.9rem; color: #7f8c8d;">
                    <a href="society-admin/register.php" style="color: #3498db; text-decoration: none;">Register New Society</a>
                </div>
            </div>
            
            <div class="option-card">
                <div style="font-size: 3rem; margin-bottom: 1rem;">⚙️</div>
                <h3>Project Admin</h3>
                <p>Super admin access to manage all societies, customers, vendors, and delivery partners across the platform.</p>
                <a href="admin/login.php" class="btn">Project Admin</a>
            </div>
            
            <div class="option-card">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🛒</div>
                <h3>Residents</h3>
                <p>Browse local shops, place orders, and file complaints. Everything you need within your society.</p>
                <a href="customer/login.php" class="btn">Resident Login</a>
            </div>
            
            <div class="option-card">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🏪</div>
                <h3>Vendors</h3>
                <p>Manage your products, track orders, and serve your community members efficiently.</p>
                <a href="shop/login.php" class="btn">Vendor Portal</a>
            </div>
            
            <div class="option-card">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🚴</div>
                <h3>Society Helpers</h3>
                <p>Handle deliveries, resolve complaints, and assist community members with their needs.</p>
                <a href="delivery-partner/login.php" class="btn">Helper Login</a>
            </div>
        </div>
        
        <div style="margin-top: 3rem; text-align: center; color: white; opacity: 0.8;">
            <p>🌟 Complete society management solution with local shopping, complaint handling, and community services</p>
        </div>
    </div>
</body>
</html>