<?php
$blogId=trim((string)($_GET['id']??''));$pageTitle=$blogId===''?'Create blog post':'Edit blog post';$pageSubtitle='Build a clear, accessible story with structured content';$activePage=$blogId===''?'blog-create':'blogs';
$adminPageStyles=['assets/css/blog-management.css?v=20261129-1'];$adminPageScript='assets/js/blog-editor.js?v=20261129-1';
require __DIR__.'/layouts/head.php';require __DIR__.'/pages/blog-editor.php';require __DIR__.'/layouts/foot.php';
