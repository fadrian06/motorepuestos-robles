<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

use function Faslatam\PsrFramework\getenv;

return static function (): PHPMailer {
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = (string) getenv('MAIL_HOST');
    $mail->SMTPAuth = true;
    $mail->Username = (string) getenv('MAIL_USERNAME');
    $mail->Password = (string) getenv('MAIL_PASSWORD');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = (int) getenv('MAIL_PORT');

    $mail->setFrom(
        (string) getenv('MAIL_FROM_ADDRESS'),
        (string) getenv('MAIL_FROM_NAME'),
    );

    $mail->isHTML(true);
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    return $mail;
};
