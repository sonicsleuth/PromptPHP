<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Languages</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Language Dictionaries</h2>
<p>
    PromptPHP can display your application in more than one language. Each language has its own dictionary file, and the
    first segment of the URL selects the language.
</p>
<p>This is the dictionary that is loaded for the current URL:</p>
<pre><code class="language-text"><?php print_r(LANG); ?></code></pre>
<br>
<p>Try these links to load another dictionary:</p>
<ul>
    <li>Default: <a href="/docs/language">http://localhost/docs/language</a></li>
    <li>English: <a href="/en/docs/language">http://localhost/en/docs/language</a></li>
    <li>French: <a href="/fr/docs/language">http://localhost/fr/docs/language</a></li>
    <li>Spanish: <a href="/es/docs/language">http://localhost/es/docs/language</a></li>
</ul>
<br>
<p>
    If the URL does not include a language, the default language is used.
</p>
<p style="color:red;">
    <strong>Note:</strong> If the URL begins with a language that is not available, the “Page not found” page loads instead of
    the page you requested. For example: http://domain.com/<strong>xx</strong>/user/1
</p>

<h3>Setting the Available Languages</h3>
<p>
    Set the default language and the available languages in <strong>/app/config/config.php</strong>:
</p>
<pre><code class="language-php">$config['default_language'] = 'en';
$config['available_languages'] = ['en', 'fr', 'es'];</code></pre>

<h3>Creating Dictionary Files</h3>
<p>
    For each language in <strong>$config['available_languages']</strong>, you must create a dictionary file in the
    <strong>/app/languages/</strong> directory. Name the file with the language code followed by “_lang.php”, for example
    <strong>en_lang.php</strong>.
</p>
<p>The framework includes three dictionary files to get you started: English, French, and Spanish.</p>
<pre><code class="language-text">/app/languages/en_lang.php
/app/languages/fr_lang.php
/app/languages/es_lang.php</code></pre>
<br>
<p>
    Each file defines an array named LANG. Each key is a term in your native language, and each value is the translation
    of that term. You can define as many terms as you need, but every dictionary file must contain an identical list of
    keys. In these examples, the native language is English:
</p>
<p><strong>/app/languages/en_lang.php</strong></p>
<pre><code class="language-php">define('LANG', [
    'Welcome' => 'Welcome',
    'Hello' => 'Hello',
    'Subscribe' => 'Subscribe',
]);</code></pre>
<br>
<p><strong>/app/languages/fr_lang.php</strong></p>
<pre><code class="language-php">define('LANG', [
    'Welcome' => 'Bienvenue',
    'Hello' => 'Bonjour',
    'Subscribe' => 'S\'abonner',
]);</code></pre>
<br>
<p><strong>/app/languages/es_lang.php</strong></p>
<pre><code class="language-php">define('LANG', [
    'Welcome' => 'Bienvenido',
    'Hello' => 'Hola',
    'Subscribe' => 'Suscribirse',
]);</code></pre>

<h3>Displaying a Translated Term</h3>
<p>
    LANG is loaded automatically, so you can use it in any Controller or View. For example:
</p>
<pre><code class="language-php">echo LANG['Welcome']; // Output when the current language is French: Bienvenue</code></pre>

<h3>Creating Links with the Current Language</h3>
<p>
    In your Controller or View file, include the Language Helper file. Then pass the URL to the
    <strong>language_url()</strong> function:
</p>
<pre><code class="language-php">require_once('../app/helpers/language.php');
echo language_url('/docs/language'); // Output when the current language is English: /en/docs/language</code></pre>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>