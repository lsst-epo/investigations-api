<?php

use craft\helpers\App;
use craft\helpers\MailerHelper;
use craft\mail\transportadapters\Smtp;

return [
    'components' => [
        'session' => function() {
            // Get the default component config:
            $config = craft\helpers\App::sessionConfig();

            // Replace component class:
            $config['class'] = yii\redis\Session::class;

            // no need to define additional properties, pull the `redis` config from `app.php`
            $config['redis'] = 'redis';

            return Craft::createObject($config);
        },
        'mailer' => function () {
            $config = App::mailerConfig();

            $adapter = MailerHelper::createTransportAdapter(
                Smtp::class,
                [
                    'host' => App::env('EMAIL_SMTP_HOST_NAME'),
                    'port' => App::env('EMAIL_SMTP_PORT'),
                    'encryptionMethod' => 'tls',
                    'useAuthentication' => false
                ]
            );

            $config['transport'] = $adapter->defineTransport();

            return Craft::createObject($config);
        }
    ],
];

?>