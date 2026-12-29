<?php
$appName = $appName ?? 'PowerDocs';
$ttlMinutes = (int) ($ttlMinutes ?? 10);
?>
<!doctype html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Verify your email')) ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f5f6fa;font-family:'Segoe UI',Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f5f6fa;">
    <tr>
        <td align="center" style="padding:36px 16px;">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;background-color:#ffffff;border:1px solid #e7eaf0;border-radius:18px;overflow:hidden;">
                <tr>
                    <td style="background:linear-gradient(135deg,#4f46e5,#4338ca);padding:24px 34px;color:#ffffff;font-size:21px;font-weight:700;letter-spacing:-0.3px;">
                        <?= e($appName) ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding:36px 34px 8px;">
                        <p style="margin:0 0 10px;font-size:15px;color:#475467;"><?= e(t('Hi :name,', ['name' => $name])) ?></p>
                        <h1 style="margin:0 0 14px;font-size:26px;line-height:1.25;color:#101828;"><?= e(t('Verify your email address')) ?></h1>
                        <p style="margin:0 0 24px;font-size:15px;line-height:1.65;color:#475467;">
                            <?= e(t('Enter the code below on the verification page to activate your :app account and open your company workspace.', ['app' => $appName])) ?>
                        </p>
                        <div style="margin:0 0 24px;padding:22px 18px;background-color:#eef2ff;border:1px solid #c7d2fe;border-radius:14px;text-align:center;">
                            <span style="display:block;margin-bottom:8px;font-size:11px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;color:#4338ca;"><?= e(t('Your verification code')) ?></span>
                            <span style="display:block;font-size:36px;line-height:1.2;font-weight:800;letter-spacing:10px;color:#312e81;font-family:Consolas,'Courier New',monospace;"><?= e($code) ?></span>
                        </div>
                        <p style="margin:0 0 12px;font-size:15px;line-height:1.65;color:#475467;">
                            <?= e(t('This code expires in :minutes minutes. For your security, never share it with anyone.', ['minutes' => $ttlMinutes])) ?>
                        </p>
                        <p style="margin:0 0 4px;font-size:15px;line-height:1.65;color:#475467;">
                            <?= e(t('If you didn’t create a :app account, you can safely ignore this email.', ['app' => $appName])) ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 34px 32px;">
                        <div style="height:1px;background-color:#e7eaf0;margin-bottom:18px;"></div>
                        <p style="margin:0;font-size:13px;line-height:1.6;color:#667085;">
                            <?= e(t('Need help? Visit the verification page and request a new code.')) ?><br>
                            <?= e(t('— The :app team', ['app' => $appName])) ?>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
