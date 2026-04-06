# Deploying This App To AWS EC2

This project is a CodeIgniter 4 app that serves from the `public/` directory and needs:

- PHP 8.1+ with common extensions
- Nginx or Apache
- MySQL or MariaDB
- Writable access to `writable/`
- A production `.env`

The files added for deployment are:

- [deploy/ec2/bootstrap-ubuntu.sh](/var/www/constructionpos/deploy/ec2/bootstrap-ubuntu.sh)
- [deploy/nginx/constructionpos.conf](/var/www/constructionpos/deploy/nginx/constructionpos.conf)
- [.env.production.example](/var/www/constructionpos/.env.production.example)

## 1. Launch the EC2 instance

Recommended baseline:

- Ubuntu 24.04 LTS
- `t3.small` or larger
- Security group:
- `22` from your IP
- `80` from the internet
- `443` from the internet

Current public host:

- `http://ec2-51-20-82-76.eu-north-1.compute.amazonaws.com/`

## 2. Copy or clone the app onto EC2

Example:

```bash
ssh -i your-key.pem ubuntu@ec2-51-20-82-76.eu-north-1.compute.amazonaws.com
sudo mkdir -p /var/www
sudo chown -R ubuntu:ubuntu /var/www
cd /var/www
git clone <your-repo-url> constructionpos
cd constructionpos
```

## 3. Install Nginx, PHP-FPM, MySQL, and required PHP extensions

Run the bootstrap script:

```bash
cd /var/www/constructionpos
sudo bash deploy/ec2/bootstrap-ubuntu.sh
```

If you use a different PHP version, pass it explicitly:

```bash
sudo PHP_VERSION=8.2 bash deploy/ec2/bootstrap-ubuntu.sh
```

If you are using the MySQL server installed on this EC2 instance, harden it and create an app database/user before continuing:

```bash
sudo mysql_secure_installation
sudo mysql
```

Example SQL:

```sql
CREATE DATABASE construction_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'construction_pos_user'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON construction_pos.* TO 'construction_pos_user'@'localhost';
FLUSH PRIVILEGES;
```

## 4. Create the production environment file

Use the example file:

```bash
cd /var/www/constructionpos
cp .env.production.example .env
```

Update at least these values in `.env`:

- `app.baseURL`
- `database.default.hostname`
- `database.default.database`
- `database.default.username`
- `database.default.password`
- `encryption.key`

Generate the encryption key after `.env` exists:

```bash
php spark key:generate
```

## 5. Install PHP dependencies

```bash
cd /var/www/constructionpos
composer install --no-dev --optimize-autoloader
```

## 6. Prepare the database

You have two valid paths for this repo.

### Option A: Use migrations

This is the cleaner option for ongoing deployments.

```bash
php spark migrate --all
```

Run any seeders you rely on:

```bash
php spark db:seed UserSeeder
php spark db:seed PosMenuSeeder
php spark db:seed AuthPermissionsSeeder
php spark db:seed GroupPermissionSeeder
php spark db:seed MergeMenuSeeder
php spark db:seed UpdateCategoryPositions
```

### Option B: Import the included SQL dump

If you want the bundled starter data exactly as shipped:

```bash
mysql -u YOUR_DB_USER -p YOUR_DB_NAME < app/Database/ci4_starter.sql
```

If you import the SQL dump, only run additional migrations that are newer than the dump contents.

## 7. Fix permissions

```bash
sudo chown -R www-data:www-data /var/www/constructionpos/writable
sudo find /var/www/constructionpos/writable -type d -exec chmod 775 {} \;
sudo find /var/www/constructionpos/writable -type f -exec chmod 664 {} \;
```

## 8. Restart services

```bash
sudo systemctl restart php8.3-fpm
sudo systemctl restart nginx
```

## 9. Enable HTTPS

If you keep using the raw EC2 hostname, leave the app on HTTP for now.
If you later attach your own domain, update `.env` and the Nginx `server_name`, then issue the certificate.

After the site resolves over HTTP, install a certificate:

```bash
sudo apt-get install -y certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com -d www.your-domain.com
```

## 10. Deploy updates later

For future releases:

```bash
cd /var/www/constructionpos
git pull
composer install --no-dev --optimize-autoloader
php spark migrate --all
sudo systemctl restart php8.3-fpm
sudo systemctl restart nginx
```

## Notes specific to this repo

- The web server root must be `public/`, not the repository root.
- The current app config contains local development defaults, so production should rely on `.env`.
- Session storage is file-based, so `writable/session` must stay writable by `www-data`.
- If you place MySQL on RDS instead of the EC2 instance, use the RDS endpoint in `.env`.
