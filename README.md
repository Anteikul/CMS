# Simple CMS in PHP

A simple content management system created as a school assignment using PHP, MariaDB, Apache, W3.CSS and TinyMCE.

## Features

- automatic web installer
- login and logout
- user roles:
  - administrator
  - editor
  - reader
  - guest
- article listing
- article creation, editing and deletion
- simple like / dislike rating
- TinyMCE WYSIWYG editor
- image upload inside articles
- simple user administration for administrator
- sample data created during installation

## Technologies used

- PHP
- MariaDB
- Apache
- W3.CSS
- TinyMCE

## Project structure

```text
cms/
├── bootstrap.sh
├── config/
│   ├── config.sample.php
│   └── config.php
├── public/
│   ├── index.php
│   ├── install.php
│   ├── login.php
│   ├── logout.php
│   ├── article_form.php
│   ├── delete_article.php
│   ├── rate_article.php
│   ├── users.php
│   ├── user_form.php
│   ├── update_user_role.php
│   ├── delete_user.php
│   ├── upload_image.php
│   └── assets/
├── src/
│   ├── db.php
│   ├── installer.php
│   ├── auth.php
│   ├── articles.php
│   └── users.php
├── storage/
├── sql/
└── README.md