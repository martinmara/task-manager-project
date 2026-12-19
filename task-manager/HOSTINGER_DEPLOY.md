# Deploy to Hostinger Web or Cloud hosting

This is a Laravel 12 application with a Vue/Vite frontend. Deploy it as a PHP website, not as a Node.js web app.

## Connect the GitHub repository

1. In hPanel, open **Websites > Manage site > Advanced > Git** and connect GitHub.
2. Select **martinmara/task-manager-project**, branch **codex/task-manager-security**, and source directory **task-manager**.
3. Deploy that source directory to the selected website's **public_html** directory.
4. Hostinger's PHP Git integration transfers files; it does not install Composer packages, build Vite assets, or run Laravel migrations. Enable SSH in hPanel if needed, then run the deployment script below after the initial deployment and after each later Git deployment.

The root .htaccess routes requests through Laravel's public directory and denies direct access to .env. Keep the .env file out of Git. See Hostinger's [Git deployment guide](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/).

## Prepare the website

1. Set the website's PHP version to **8.3 or newer**.
2. Create a MySQL database and database user in hPanel.
3. Connect over SSH and change to the deployed app directory, usually **~/domains/<domain>/public_html**.
4. Copy .env.example to .env, then set production values:

    APP_NAME="Task Manager"
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://your-domain.example
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=your_hostinger_database
    DB_USERNAME=your_hostinger_database_user
    DB_PASSWORD=your_strong_database_password

Keep APP_KEY blank for the first deployment; the script generates it once and preserves it on later runs. Configure SMTP values as well so registration and email verification can send mail. Do not commit .env, database credentials, or mail credentials.

Run the deployment script from the application directory:

    bash deploy-hostinger.sh

It verifies production settings and PHP/Node versions, installs production Composer dependencies, builds the Vite assets, applies pending migrations, clears stale caches, and rebuilds Laravel's optimized caches. Back up the database before applying migrations to a site that already contains data. Hostinger's [Laravel deployment guide](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/) explains the PHP/public-directory setup.

## Provision the first admin

The database seeder does not create a default administrator. To provision one, temporarily add TASK_MANAGER_SEED_ADMIN_EMAIL and a unique TASK_MANAGER_SEED_ADMIN_PASSWORD of at least 16 characters to .env, then run:

    php artisan config:clear
    php artisan db:seed --class=UserSeeder

Remove both temporary variables from .env and run bash deploy-hostinger.sh again to rebuild the production cache without the secret.

## Ongoing deployments

Push changes to the connected branch. Hostinger will pull the PHP source; then reconnect over SSH and run bash deploy-hostinger.sh from the app directory so Composer, Vite, migrations, and Laravel caches stay in sync. Never regenerate APP_KEY after the first deployment.
