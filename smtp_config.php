<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once '/opt/eden/shared/mail/vendor/autoload.php';

function configureCirculApuSmtp(PHPMailer $mail): void
{
    $mail->isSMTP();
    $mail->Host = 'eden-mail';
    $mail->Port = 587;
    $mail->SMTPAuth = false;
    $mail->SMTPAutoTLS = false;
    $mail->SMTPSecure = '';
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom('noreply@zolstice.me', 'CirculAPU');
}
