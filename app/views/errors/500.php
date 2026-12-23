<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
 * ERROR PAGE: SOMETHING WENT WRONG (status 500)
 * AI GUIDANCE: keep this page simple. It must work without a Controller, a Helper, or the database, so do not call
 * extend_view(), load_style(), or a Model here. Never display details of an error.
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something went wrong</title>
    <link rel="stylesheet" href="<?php echo WEB_ROOT; ?>css/reset.css">
    <link rel="stylesheet" href="<?php echo WEB_ROOT; ?>css/main.css">
</head>
<body>
<h2>Something went wrong</h2>
<p>The page could not be loaded. Please try again later.</p>
<p><a href="<?php echo WEB_ROOT; ?>">Go to the Home page</a></p>
</body>
</html>
