<div align="center">

# Simple CMS

A lightweight AI-assisted content management system built with PHP, MariaDB, Apache, W3.CSS, and TinyMCE.

<p>
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/MariaDB-Database-003545?logo=mariadb&logoColor=white" alt="MariaDB">
  <img src="https://img.shields.io/badge/Apache-Web%20Server-D22128?logo=apache&logoColor=white" alt="Apache">
  <img src="https://img.shields.io/badge/TinyMCE-Rich%20Text-0D96F6?logo=tinymce&logoColor=white" alt="TinyMCE">
  <img src="https://img.shields.io/badge/UI-W3.CSS-1E88E5" alt="W3.CSS">
  <img src="https://img.shields.io/badge/Languages-English%20%7C%20Czech%20%7C%20Chinese-success" alt="Languages">
</p>
</div>

## Summary

* See [Installation](#installation) for server setup and bootstrap commands.
* See [Demo Accounts](#demo-accounts) for default testing credentials.
* See [Project Structure](#project-structure) for an overview of folders and files.
* See [License](#license) for licensing information.


## Features

* Responsive magazine-style homepage with light/dark theme support.
* Article categories, category filtering, featured posts, reading-time estimates, search and sorting.
* Role-based publishing: administrators manage everything, editors manage their own articles, readers can interact.
* Comments and one-vote-per-user like/dislike reactions.
* Multilingual UI: English, Czech and Chinese.

## Installation

1. Clone the repository into the web directory:

```bash
mkdir /var/www
cd /var/www
git clone https://github.com/Anteikul/CMS.git
cd /var/www/cms

```

2. Make the bootstrap script executable:

```bash
chmod +x bootstrap.sh
```

3. Run the bootstrap script with root privileges (change variables if needed):

```bash
./bootstrap.sh
```

4. Open the CMS in your browser:

```text
http://SERVER_IP/
```

Optional pages:

```text
http://SERVER_IP/install.php
http://SERVER_IP/adminer
```

## Demo Accounts


### Administrator

* E-mail: `admin@example.com`
* Password: `admin123`


### Editor

* E-mail: `editor@example.com`
* Password: `editor123`

### Reader

* E-mail: `reader@example.com`
* Password: `reader123`

## Project Structure

```text
cms/
├── bootstrap.sh
├── config/
│   └── config.sample.php
├── public/
│   ├── index.php
│   ├── install.php
│   ├── article.php
│   ├── article_form.php
│   ├── delete_article.php
│   ├── login.php
│   ├── logout.php
│   ├── rate_article.php
│   ├── register.php
│   ├── upload_image.php
│   ├── users.php
│   ├── user_form.php
│   ├── update_user_role.php
│   ├── delete_user.php
│   └── assets/
│       ├── css/
│       │   └── app.css
│       ├── js/
│       │   └── theme.js
│       ├── uploads/
│       └── tinymce/
├── src/
│   ├── articles.php
│   ├── auth.php
│   ├── db.php
│   ├── installer.php
│   ├── schema.php
│   └── users.php
├── storage/
│   ├── install.lock.example
│   └── logs/
├── .gitignore
├── README.md
└── LICENSE
```

## License

See the [LICENSE](./LICENSE) file.
# CMS
