<div align="center">

# Simple CMS

A lightweight AI-assisted content management system built with PHP, MariaDB, Apache, W3.CSS, and TinyMCE.

**PHP** • **MariaDB** • **Apache** • **W3.CSS** • **TinyMCE** • **Git**

</div>

## Summary

* See [Installation](#installation) for server setup and bootstrap commands.
* See [Demo Accounts](#demo-accounts) for default testing credentials.
* See [Project Structure](#project-structure) for an overview of folders and files.
* See [License](#license) for licensing information.

## Installation

1. Clone the repository into the web directory:

```bash
mkdir /var/www
cd /var/www
git clone https://gitlab.panska.cz/Skarecky/cms.git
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
# CMS
