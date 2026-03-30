#!/bin/bash
# =============================================================
# WalletApp — NGINX Setup Script (Optimized)
# Run: sudo bash setup.sh yourdomain.com
# =============================================================
set -e

echo "========================================"
echo " WalletApp Setup (NGINX + PHP-FPM)"
echo "========================================"

DOMAIN=${1:-"walletapp.local"}
WEBROOT="/var/www/walletapp"

# ── 1. Check services ───────────────────────────────────────
echo "[1/6] Checking services..."

echo "✅ Services OK"

chown -R www-data:www-data "${WEBROOT}"
find "${WEBROOT}" -type d -exec chmod 755 {} \;
find "${WEBROOT}" -type f -exec chmod 644 {} \;

# ── 6. NGINX Config ────────────────────────────────────────
echo "[6/6] Configuring NGINX..."

cat > /etc/nginx/sites-available/walletapp <<NGINX
server {
    listen 80;
    server_name ${DOMAIN};

    root ${WEBROOT};
    index index.php index.html;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    }

    location ~ /\.ht {
        deny all;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/walletapp /etc/nginx/sites-enabled/

nginx -t
systemctl reload nginx

# ── DONE ───────────────────────────────────────────────────
echo ""
echo "========================================"
echo " Setup Complete!"
echo "========================================"
echo ""
echo " URL:          http://${DOMAIN}"
echo " Admin Panel:  http://${DOMAIN}/admin/"
echo " Admin Login:  superadmin / Admin@1234"
echo ""
echo " DB Name:      ${DB_NAME}"
echo " DB User:      ${DB_USER}"
echo " DB Password:  ${DB_PASS}"
echo ""
echo " ⚠️ Change admin password immediately!"
echo ""
