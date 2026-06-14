<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #334155; margin: 0; padding: 0; background-color: #f8fafc; }
        .wrapper { width: 100%; padding: 40px 0; background-color: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        <?php 
        $primary      = $settings['primary_color'] ?? '#3b5fc0'; 
        $primaryHover = function_exists('adjustBrightness') ? adjustBrightness($primary, -15) : '#2d4fa8';
        ?>
        .header { background: linear-gradient(135deg, <?= $primary ?> 0%, <?= $primaryHover ?> 100%); padding: 30px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .content { padding: 40px 30px; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #f1f5f9; }
        .btn { display: inline-block; padding: 12px 24px; background-color: <?= $primary ?>; color: #ffffff !important; text-decoration: none; border-radius: 6px; font-weight: 600; margin-top: 20px; }
        .footer p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <div class="header">
                <h1><?= e($appName) ?></h1>
            </div>
            <div class="content">
                <?= $content ?>
            </div>
            <div class="footer">
                <p>&copy; <?= date('Y') ?> — <strong><?= e($collectivite) ?></strong></p>
                <p>Propulsé par KronoCore</p>
            </div>
        </div>
    </div>
</body>
</html>
