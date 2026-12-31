<?php
// includes/header.php
// Har page ke upar include karo
// $page_title set karo include karne se pehle
if (!isset($page_title)) $page_title = "Evento";
if (!isset($base)) $base = "../"; // default: subfolder se
?>
<!doctype html>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title><?= htmlspecialchars($page_title) ?> - Evento</title>
    <meta name="description" content="Evento - Smart Freelance Event Organizer & Budget Management Platform">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="<?= $base ?>assets/img/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500;1,600&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">
    <!-- CSS -->
    <link rel="stylesheet" href="<?= $base ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/owl.carousel.min.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/slicknav.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/flaticon.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/gijgo.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/animate.min.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/magnific-popup.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/themify-icons.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/slick.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/nice-select.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/evento-global.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/ev-components.css">
</head>
<body>
    <!-- Preloader -->
    <div id="preloader-active">
        <div class="preloader d-flex align-items-center justify-content-center">
            <div class="preloader-inner position-relative">
                <div class="preloader-circle"></div>
                <div class="preloader-img pere-text">
                    <img src="<?= $base ?>assets/img/logo/loder.png" alt="">
                </div>
            </div>
        </div>
    </div>
