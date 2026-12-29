# Mettre en ligne

Il faut PHP 8.3, une base MySQL 5.7.9 ou MariaDB 10.4.3 (ou plus récentes) et un serveur web. Node.js et Composer servent à préparer les fichiers, pas à les faire tourner : on peut le faire sur un autre poste puis tout copier.

1. Préparer les fichiers :

   ```
   cd frontend && npm ci && npm run build        # compile les pages dans backend/public
   cd ../backend && composer install --no-dev --optimize-autoloader
   composer dump-env prod                        # sans le mode développement
   php bin/console cache:clear
   ```

2. Faire servir au serveur web le dossier `backend/public`, et lui seul. Le reste du dépôt contient des mots de passe et ne doit pas être accessible. GRR doit être à la racine d'un domaine ou d'un sous-domaine.

   - Apache : le fichier `.htaccess` de ce dossier suffit, avec `AllowOverride All` et le module `rewrite`.
   - Nginx :

     ```
     root /chemin/vers/grr/backend/public;
     location = / { rewrite ^ /index.php last; }
     location / { try_files $uri /index.php$is_args$args; }
     location ~ ^/index\.php$ {
         include fastcgi_params;
         fastcgi_pass unix:/run/php/php8.3-fpm.sock;
         fastcgi_param SCRIPT_FILENAME $document_root/index.php;
     }
     ```

3. Laisser le serveur web écrire dans `backend/var` et `personnalisation`.
4. Pour mettre à jour un site existant, sauvegarder sa base puis copier son dossier `personnalisation` à la place de celui-ci. Il contient la connexion à la base, les fichiers joints et les images.
5. Ouvrir le site : l'installation démarre, ou la mise à jour si `personnalisation/connect.inc.php` désigne la base d'une ancienne version.
