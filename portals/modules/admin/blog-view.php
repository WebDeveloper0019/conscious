<?php
$blogId=trim((string)($_GET['id']??''));$pageTitle='Blog record';$pageSubtitle='Review publication, metadata and article content';$activePage='blogs';
$adminPageStyles=['assets/css/blog-management.css?v=20261129-1'];$adminPageScript='assets/js/blog-view.js?v=20261129-1';
require __DIR__.'/layouts/head.php';require __DIR__.'/pages/blog-view.php';require __DIR__.'/layouts/foot.php';
