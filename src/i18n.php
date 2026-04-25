<?php
declare(strict_types=1);

/**
 * Returns all supported UI languages.
 */
function cmsSupportedLanguages(): array
{
    return [
        'en' => 'English',
        'cs' => 'Čeština',
        'zh' => '中文',
    ];
}

/**
 * Initializes language preference from GET or session.
 */
function initializeLanguagePreference(): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $initialized = true;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $supported = cmsSupportedLanguages();
    $requested = (string)($_GET['lang'] ?? '');

    if ($requested !== '' && isset($supported[$requested])) {
        $_SESSION['lang'] = $requested;
        return;
    }

    if (!isset($_SESSION['lang']) || !isset($supported[(string)$_SESSION['lang']])) {
        $_SESSION['lang'] = 'en';
    }
}

/**
 * Returns the current UI language code.
 */
function cmsCurrentLanguage(): string
{
    $supported = cmsSupportedLanguages();

    if (session_status() === PHP_SESSION_ACTIVE) {
        $lang = (string)($_SESSION['lang'] ?? 'en');
        return isset($supported[$lang]) ? $lang : 'en';
    }

    $requested = (string)($_GET['lang'] ?? 'en');
    return isset($supported[$requested]) ? $requested : 'en';
}

/**
 * Returns the html lang attribute for the current language.
 */
function cmsHtmlLang(): string
{
    return match (cmsCurrentLanguage()) {
        'cs' => 'cs',
        'zh' => 'zh-CN',
        default => 'en',
    };
}

/**
 * Basic translation helper.
 */
function tr(string $text, array $replace = []): string
{
    static $translations = [
        'cs' => [
            'Simple CMS' => 'Simple CMS',
            'Logged in as:' => 'Přihlášen jako:',
            'You are browsing as guest.' => 'Prohlížíte jako host.',
            'Logout' => 'Odhlásit se',
            'My profile' => 'Můj profil',
            'Users' => 'Uživatelé',
            'Login' => 'Přihlášení',
            'Register' => 'Registrace',
            'Homepage' => 'Hlavní stránka',
            'Back to homepage' => 'Zpět na hlavní stránku',
            'Article created successfully.' => 'Článek byl úspěšně vytvořen.',
            'Article updated successfully.' => 'Článek byl úspěšně upraven.',
            'Article deleted successfully.' => 'Článek byl úspěšně smazán.',
            'Comment added successfully.' => 'Komentář byl úspěšně přidán.',
            'Comment deleted successfully.' => 'Komentář byl úspěšně smazán.',
            'Please enter a comment.' => 'Zadejte prosím komentář.',
            'The selected comment was not found.' => 'Vybraný komentář nebyl nalezen.',
            'You do not have permission to delete this comment.' => 'Nemáte oprávnění smazat tento komentář.',
            'This homepage supports article listing, role-based article management, simple article rating, comments and three UI languages.' => 'Tato hlavní stránka podporuje seznam článků, správu článků podle rolí, jednoduché hodnocení, komentáře a tři jazyky rozhraní.',
            'Your role:' => 'Vaše role:',
            'You can manage all articles and all users.' => 'Můžete spravovat všechny články i všechny uživatele.',
            'You can create articles and manage your own articles.' => 'Můžete vytvářet články a spravovat své vlastní články.',
            'You can read articles, rate them and add comments.' => 'Můžete číst články, hodnotit je a přidávat komentáře.',
            'Guests can only read articles. To rate articles or access more features, please log in.' => 'Hosté mohou články pouze číst. Pro hodnocení článků a další funkce se prosím přihlaste.',
            'Create new article' => 'Vytvořit nový článek',
            'Search and sort articles' => 'Vyhledávání a řazení článků',
            'Search' => 'Hledat',
            'Sort by' => 'Řadit podle',
            'Search by title or content' => 'Hledat podle nadpisu nebo obsahu',
            'Newest first' => 'Nejnovější první',
            'Oldest first' => 'Nejstarší první',
            'Most liked' => 'Nejoblíbenější',
            'Apply' => 'Použít',
            'Reset' => 'Obnovit',
            'Articles' => 'Články',
            'No articles match your search.' => 'Žádné články neodpovídají hledání.',
            'No articles found.' => 'Nebyly nalezeny žádné články.',
            'Author:' => 'Autor:',
            'Published:' => 'Publikováno:',
            'Read more' => 'Číst více',
            'Like' => 'To se mi líbí',
            'Dislike' => 'To se mi nelíbí',
            'Edit' => 'Upravit',
            'Delete' => 'Smazat',
            'Are you sure you want to delete this article?' => 'Opravdu chcete tento článek smazat?',
            'Comments' => 'Komentáře',
            'No comments yet. Be the first one to write something.' => 'Zatím tu nejsou žádné komentáře. Buďte první, kdo něco napíše.',
            'Write a comment' => 'Napsat komentář',
            'Add comment' => 'Přidat komentář',
            'Guests can read comments, but only logged-in users can add them.' => 'Hosté mohou komentáře číst, ale přidávat je mohou jen přihlášení uživatelé.',
            'Delete comment' => 'Smazat komentář',
            'Article not found.' => 'Článek nebyl nalezen.',
            'You do not have permission to edit this article.' => 'Nemáte oprávnění upravit tento článek.',
            'Please fill in both title and content.' => 'Vyplňte prosím nadpis i obsah.',
            'Edit article' => 'Upravit článek',
            'Create article' => 'Vytvořit článek',
            'Title' => 'Nadpis',
            'Content' => 'Obsah',
            'Save changes' => 'Uložit změny',
            'Cancel' => 'Zrušit',
            'Please fill in both title and content.' => 'Vyplňte prosím nadpis i obsah.',
            'Login - CMS' => 'Přihlášení - CMS',
            'Please sign in to access role-based features of the CMS.' => 'Přihlaste se pro přístup k funkcím CMS podle rolí.',
            'Account created successfully. You can log in now.' => 'Účet byl úspěšně vytvořen. Nyní se můžete přihlásit.',
            'Please enter both e-mail and password.' => 'Zadejte prosím e-mail i heslo.',
            'Invalid e-mail or password.' => 'Neplatný e-mail nebo heslo.',
            'E-mail' => 'E-mail',
            'Password' => 'Heslo',
            'Back to homepage' => 'Zpět na hlavní stránku',
            'Register - CMS' => 'Registrace - CMS',
            'Create your reader account.' => 'Vytvořte si čtenářský účet.',
            'First name' => 'Jméno',
            'Last name' => 'Příjmení',
            'Confirm password' => 'Potvrzení hesla',
            'Create account' => 'Vytvořit účet',
            'Please fill in all required fields.' => 'Vyplňte prosím všechna povinná pole.',
            'Please enter a valid e-mail address.' => 'Zadejte prosím platnou e-mailovou adresu.',
            'This e-mail address is already used.' => 'Tato e-mailová adresa se již používá.',
            'Password must have at least 6 characters.' => 'Heslo musí mít alespoň 6 znaků.',
            'Passwords do not match.' => 'Hesla se neshodují.',
            'My profile - CMS' => 'Můj profil - CMS',
            'Your profile was updated successfully.' => 'Váš profil byl úspěšně upraven.',
            'This e-mail address is already used by another user.' => 'Tuto e-mailovou adresu již používá jiný uživatel.',
            'New password must have at least 6 characters.' => 'Nové heslo musí mít alespoň 6 znaků.',
            'Please fill in first name, last name and e-mail.' => 'Vyplňte prosím jméno, příjmení a e-mail.',
            'Leave blank to keep your current password' => 'Nechte prázdné, pokud chcete ponechat současné heslo',
            'Save profile' => 'Uložit profil',
            'Here you can update your personal information and optionally set a new password.' => 'Zde můžete upravit své osobní údaje a případně nastavit nové heslo.',
            'Role' => 'Role',
            'User Administration - CMS' => 'Správa uživatelů - CMS',
            'User Administration' => 'Správa uživatelů',
            'Only administrators can manage users.' => 'Uživatele mohou spravovat pouze administrátoři.',
            'User created successfully.' => 'Uživatel byl úspěšně vytvořen.',
            'User role updated successfully.' => 'Role uživatele byla úspěšně změněna.',
            'User deleted successfully.' => 'Uživatel byl úspěšně smazán.',
            'User password updated successfully.' => 'Heslo uživatele bylo úspěšně změněno.',
            'Please enter a new password.' => 'Zadejte prosím nové heslo.',
            'Selected user was not found.' => 'Vybraný uživatel nebyl nalezen.',
            'ID' => 'ID',
            'Password' => 'Heslo',
            'Actions' => 'Akce',
            'You cannot change your own role' => 'Nemůžete změnit svou vlastní roli',
            'Save role' => 'Uložit roli',
            'New password' => 'Nové heslo',
            'Change password' => 'Změnit heslo',
            'You cannot delete yourself' => 'Nemůžete smazat sama sebe',
            'Are you sure you want to delete this user?' => 'Opravdu chcete tohoto uživatele smazat?',
            'Create new user' => 'Vytvořit nového uživatele',
            'Create user - CMS' => 'Vytvořit uživatele - CMS',
            'Only administrators can create new users.' => 'Nové uživatele mohou vytvářet pouze administrátoři.',
            'Invalid role selected.' => 'Byla vybrána neplatná role.',
            'Create user' => 'Vytvořit uživatele',
            'Administrator' => 'Administrátor',
            'Editor' => 'Redaktor',
            'Reader' => 'Čtenář',
            'Guest' => 'Host',
            'Language' => 'Jazyk',
            'Choose language' => 'Vybrat jazyk',
            'Dark mode' => 'Tmavý režim',
            'Light mode' => 'Světlý režim',
            'Show article comments' => 'Zobrazit komentáře k článku',
            'Hide article comments' => 'Skrýt komentáře článku',
            'This homepage supports article listing, role-based article management, categories, featured posts, simple article rating, comments and three UI languages.' => 'Tato hlavní stránka podporuje seznam článků, správu podle rolí, kategorie, doporučené příspěvky, hodnocení, komentáře a tři jazyky rozhraní.',
            'Publication overview' => 'Přehled publikace',
            'Published articles' => 'Publikované články',
            'Likes' => 'Líbí se',
            'Categories' => 'Kategorie',
            'Most discussed' => 'Nejdiskutovanější',
            'Category' => 'Kategorie',
            'All categories' => 'Všechny kategorie',
            'Featured' => 'Doporučeno',
            '{minutes} min read' => '{minutes} min čtení',
            'Reading time' => 'Doba čtení',
            'Mark as featured' => 'Označit jako doporučené',
        ],
        'zh' => [
            'Simple CMS' => 'Simple CMS',
            'Logged in as:' => '当前登录用户：',
            'You are browsing as guest.' => '您正在以访客身份浏览。',
            'Logout' => '退出登录',
            'My profile' => '我的资料',
            'Users' => '用户',
            'Login' => '登录',
            'Register' => '注册',
            'Homepage' => '首页',
            'Back to homepage' => '返回首页',
            'Article created successfully.' => '文章已成功创建。',
            'Article updated successfully.' => '文章已成功更新。',
            'Article deleted successfully.' => '文章已成功删除。',
            'Comment added successfully.' => '评论已成功添加。',
            'Comment deleted successfully.' => '评论已成功删除。',
            'Please enter a comment.' => '请输入评论。',
            'The selected comment was not found.' => '未找到所选评论。',
            'You do not have permission to delete this comment.' => '您没有权限删除此评论。',
            'This homepage supports article listing, role-based article management, simple article rating, comments and three UI languages.' => '此首页支持文章列表、基于角色的文章管理、简单评分、评论以及三种界面语言。',
            'Your role:' => '您的角色：',
            'You can manage all articles and all users.' => '您可以管理所有文章和所有用户。',
            'You can create articles and manage your own articles.' => '您可以创建文章并管理自己的文章。',
            'You can read articles, rate them and add comments.' => '您可以阅读文章、评分并添加评论。',
            'Guests can only read articles. To rate articles or access more features, please log in.' => '访客只能阅读文章。若要评分或使用更多功能，请先登录。',
            'Create new article' => '创建新文章',
            'Search and sort articles' => '搜索和排序文章',
            'Search' => '搜索',
            'Sort by' => '排序方式',
            'Search by title or content' => '按标题或内容搜索',
            'Newest first' => '最新优先',
            'Oldest first' => '最早优先',
            'Most liked' => '点赞最多',
            'Apply' => '应用',
            'Reset' => '重置',
            'Articles' => '文章',
            'No articles match your search.' => '没有文章符合您的搜索条件。',
            'No articles found.' => '未找到文章。',
            'Author:' => '作者：',
            'Published:' => '发布时间：',
            'Read more' => '阅读全文',
            'Like' => '赞',
            'Dislike' => '踩',
            'Edit' => '编辑',
            'Delete' => '删除',
            'Are you sure you want to delete this article?' => '您确定要删除这篇文章吗？',
            'Comments' => '评论',
            'No comments yet. Be the first one to write something.' => '还没有评论，来写下第一条吧。',
            'Write a comment' => '写评论',
            'Add comment' => '添加评论',
            'Guests can read comments, but only logged-in users can add them.' => '访客可以阅读评论，但只有已登录用户可以添加评论。',
            'Delete comment' => '删除评论',
            'Article not found.' => '未找到文章。',
            'You do not have permission to edit this article.' => '您没有权限编辑此文章。',
            'Please fill in both title and content.' => '请填写标题和内容。',
            'Edit article' => '编辑文章',
            'Create article' => '创建文章',
            'Title' => '标题',
            'Content' => '内容',
            'Save changes' => '保存更改',
            'Cancel' => '取消',
            'Login - CMS' => '登录 - CMS',
            'Please sign in to access role-based features of the CMS.' => '请登录以使用基于角色的 CMS 功能。',
            'Account created successfully. You can log in now.' => '账户已成功创建，现在可以登录。',
            'Please enter both e-mail and password.' => '请输入电子邮件和密码。',
            'Invalid e-mail or password.' => '电子邮件或密码无效。',
            'E-mail' => '电子邮件',
            'Password' => '密码',
            'Register - CMS' => '注册 - CMS',
            'Create your reader account.' => '创建您的读者账户。',
            'First name' => '名字',
            'Last name' => '姓氏',
            'Confirm password' => '确认密码',
            'Create account' => '创建账户',
            'Please fill in all required fields.' => '请填写所有必填字段。',
            'Please enter a valid e-mail address.' => '请输入有效的电子邮件地址。',
            'This e-mail address is already used.' => '该电子邮件地址已被使用。',
            'Password must have at least 6 characters.' => '密码至少需要 6 个字符。',
            'Passwords do not match.' => '两次输入的密码不一致。',
            'My profile - CMS' => '我的资料 - CMS',
            'Your profile was updated successfully.' => '您的资料已成功更新。',
            'This e-mail address is already used by another user.' => '该电子邮件地址已被其他用户使用。',
            'New password must have at least 6 characters.' => '新密码至少需要 6 个字符。',
            'Please fill in first name, last name and e-mail.' => '请填写名字、姓氏和电子邮件。',
            'Leave blank to keep your current password' => '留空则保留当前密码',
            'Save profile' => '保存资料',
            'Here you can update your personal information and optionally set a new password.' => '您可以在这里更新个人信息，并可选择设置新密码。',
            'Role' => '角色',
            'User Administration - CMS' => '用户管理 - CMS',
            'User Administration' => '用户管理',
            'Only administrators can manage users.' => '只有管理员可以管理用户。',
            'User created successfully.' => '用户已成功创建。',
            'User role updated successfully.' => '用户角色已成功更新。',
            'User deleted successfully.' => '用户已成功删除。',
            'User password updated successfully.' => '用户密码已成功更新。',
            'Please enter a new password.' => '请输入新密码。',
            'Selected user was not found.' => '未找到所选用户。',
            'ID' => 'ID',
            'Actions' => '操作',
            'You cannot change your own role' => '您不能修改自己的角色',
            'Save role' => '保存角色',
            'New password' => '新密码',
            'Change password' => '修改密码',
            'You cannot delete yourself' => '您不能删除自己',
            'Are you sure you want to delete this user?' => '您确定要删除此用户吗？',
            'Create new user' => '创建新用户',
            'Create user - CMS' => '创建用户 - CMS',
            'Only administrators can create new users.' => '只有管理员可以创建新用户。',
            'Invalid role selected.' => '所选角色无效。',
            'Create user' => '创建用户',
            'Administrator' => '管理员',
            'Editor' => '编辑',
            'Reader' => '读者',
            'Guest' => '访客',
            'Language' => '语言',
            'Choose language' => '选择语言',
            'Dark mode' => '深色模式',
            'Light mode' => '浅色模式',
            'Show article comments' => '显示文章评论',
            'Hide article comments' => '隐藏文章评论',
            'This homepage supports article listing, role-based article management, categories, featured posts, simple article rating, comments and three UI languages.' => '此首页支持文章列表、基于角色的文章管理、分类、精选文章、评分、评论以及三种界面语言。',
            'Publication overview' => '发布概览',
            'Published articles' => '已发布文章',
            'Likes' => '点赞',
            'Categories' => '分类',
            'Most discussed' => '评论最多',
            'Category' => '分类',
            'All categories' => '全部分类',
            'Featured' => '精选',
            '{minutes} min read' => '{minutes} 分钟阅读',
            'Reading time' => '阅读时间',
            'Mark as featured' => '标记为精选',
        ],
    ];

    $lang = cmsCurrentLanguage();
    $translated = $translations[$lang][$text] ?? $text;

    foreach ($replace as $key => $value) {
        $translated = str_replace('{' . $key . '}', (string)$value, $translated);
    }

    return $translated;
}

/**
 * Builds the current page URL with a different lang parameter.
 */
function cmsLanguageSwitchUrl(string $lang): string
{
    $supported = cmsSupportedLanguages();
    if (!isset($supported[$lang])) {
        $lang = 'en';
    }

    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path === '') {
        $path = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
    }

    $query = [];
    parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $query);
    $query['lang'] = $lang;

    return $path . '?' . http_build_query($query);
}

/**
 * Renders a compact language switcher as a dropdown.
 */
function renderLanguageSwitcher(): string
{
    $current = cmsCurrentLanguage();
    $hiddenInputs = '';

    foreach ($_GET as $key => $value) {
        if ($key === 'lang' || is_array($value)) {
            continue;
        }

        $hiddenInputs .= '<input type="hidden" name="' . htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '">';
    }

    $options = '';
    foreach (cmsSupportedLanguages() as $code => $label) {
        $selected = $code === $current ? ' selected' : '';
        $options .= '<option value="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
    }

    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path === '') {
        $path = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
    }

    return '<form class="w3-bar-item w3-right language-switcher" method="get" action="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '">'
        . $hiddenInputs
        . '<label class="language-label" for="language-select">' . htmlspecialchars(tr('Language'), ENT_QUOTES, 'UTF-8') . ':</label>'
        . '<select id="language-select" name="lang" class="w3-select language-select" aria-label="' . htmlspecialchars(tr('Choose language'), ENT_QUOTES, 'UTF-8') . '" onchange="this.form.submit()">'
        . $options
        . '</select>'
        . '</form>';
}

/**
 * Renders the translated theme toggle button.
 */
function renderThemeToggle(): string
{
    return '<button '
        . 'id="theme-toggle" '
        . 'class="w3-bar-item theme-toggle w3-right" '
        . 'type="button" '
        . 'data-light-label="☀ ' . htmlspecialchars(tr('Light mode'), ENT_QUOTES, 'UTF-8') . '" '
        . 'data-dark-label="🌙 ' . htmlspecialchars(tr('Dark mode'), ENT_QUOTES, 'UTF-8') . '"></button>';
}

/**
 * Returns TinyMCE language configuration only when local pack exists.
 */
function cmsTinyMceLanguageConfig(): array
{
    $lang = cmsCurrentLanguage();
    $map = [
        'cs' => 'cs',
        'zh' => 'zh_CN',
    ];

    if (!isset($map[$lang])) {
        return [];
    }

    $code = $map[$lang];
    $file = __DIR__ . '/../public/assets/tinymce/js/tinymce/langs/' . $code . '.js';

    if (!file_exists($file)) {
        return [];
    }

    return [
        'language' => $code,
        'language_url' => 'assets/tinymce/js/tinymce/langs/' . $code . '.js',
    ];
}
