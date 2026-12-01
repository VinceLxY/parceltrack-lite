# Deploying ParcelTrack Lite to a cloud server

Rubric 1b: a system on a cloud server can earn full marks; local only loses 5 marks.
This guide uses one small **Ubuntu 24.04** virtual machine (DigitalOcean, AWS Lightsail, Azure for Students
or Google Cloud — the smallest 1 GB plan is enough). Time needed: about 45 minutes.

## 1. Create the server
1. Create an Ubuntu 24.04 VM. Allow inbound ports **22 (SSH), 80 (HTTP), 443 (HTTPS)** only.
2. Note the public IP address, e.g. `203.0.113.10`.
3. Connect: `ssh root@203.0.113.10` (Windows: PowerShell or PuTTY).

## 2. Install Apache, PHP and MariaDB
```bash
apt update && apt -y upgrade
apt -y install apache2 mariadb-server php libapache2-mod-php php-mysql php-gd git unzip
mysql_secure_installation          # set a root password, remove anonymous users and test DB
```

## 3. Get the code
```bash
cd /var/www/html
git clone https://github.com/<username>/parceltrack-lite.git
# private repo: GitHub asks for a username + personal access token (Settings > Developer settings > Tokens)
```

## 4. Database with a least-privilege account (P4: never root)
```bash
mysql -u root -p < /var/www/html/parceltrack-lite/database/parceltrack.sql
mysql -u root -p
```
```sql
CREATE USER 'parceltrack_app'@'localhost' IDENTIFIED BY '<a long random password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON parceltrack_db.* TO 'parceltrack_app'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 5. Configuration (secrets stay out of Git)
```bash
cd /var/www/html/parceltrack-lite
cp config.sample.php config.local.php
nano config.local.php        # set db_user = parceltrack_app and the password from step 4
mkdir -p /var/www/parceltrack_uploads                    # photos OUTSIDE the web root (/var/www/html)
chown -R www-data:www-data /var/www/parceltrack_uploads logs
chmod 750 /var/www/parceltrack_uploads
chmod 640 config.local.php && chown root:www-data config.local.php
```

## 6. Apache: enable .htaccess and hide errors
```bash
cat > /etc/apache2/conf-available/parceltrack.conf <<'EOF'
<Directory /var/www/html/parceltrack-lite>
    AllowOverride All
    Options -Indexes
</Directory>
ServerTokens Prod
ServerSignature Off
EOF
a2enconf parceltrack
a2enmod rewrite headers
sed -i 's/^display_errors = .*/display_errors = Off/; s/^expose_php = .*/expose_php = Off/' /etc/php/*/apache2/php.ini
systemctl restart apache2
```
Check: `http://203.0.113.10/parceltrack-lite/login.php` shows the login page, and
`http://203.0.113.10/parceltrack-lite/config.local.php` and `/lib/bootstrap.php` return **403**.

## 7. HTTPS (recommended)
HTTPS needs a domain name. Free options: a student domain (GitHub Student Pack) or a free DuckDNS name
pointing to the server IP. Then:
```bash
apt -y install certbot python3-certbot-apache
certbot --apache -d your-name.duckdns.org
```
With HTTPS the session cookie is automatically marked `Secure` (see `lib/bootstrap.php`).

## 8. Firewall and data retention
```bash
ufw allow OpenSSH && ufw allow 'Apache Full' && ufw enable
# P3: anonymise recipient data 12 months after delivery, every night at 02:15
( crontab -l 2>/dev/null; echo "15 2 * * * php /var/www/html/parceltrack-lite/maintenance/anonymise_old_parcels.php" ) | crontab -
```

## 9. Updating after new commits
```bash
cd /var/www/html/parceltrack-lite && git pull
```

## Demo checklist on the cloud server
- Log in as Admin, Seller and Rider — all roles online.
- Run the attack demos from the test document against the public URL.
- Show that `config.local.php` is not in GitHub and returns 403 on the server.
