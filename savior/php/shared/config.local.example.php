<?php
/* ==========================================================
   CONFIG.LOCAL.EXAMPLE — template untuk config.local.php
   Salin file ini ke config.local.php lalu isi nilai rahasia.
   JANGAN commit config.local.php ke git.
   ========================================================== */

// Mailgun API
const MAILGUN_KEY    = '';
const MAILGUN_DOMAIN = '';

// Gmail SMTP (App Password 16 digit tanpa spasi)
const SMTP_HOST     = 'smtp.gmail.com';
const SMTP_PORT     = 587;
const SMTP_USER     = '';
const SMTP_PASS     = '';
const SMTP_FROM     = '';
const SMTP_FROMNAME = 'Student Savior';

// Resend API (opsional)
const RESEND_KEY    = '';