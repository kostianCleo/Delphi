<?php
// Налаштування. ЗМІНІТЬ значення на ваші (дані бази — з панелі хостингу).
return [
    'db_host' => 'localhost',
    'db_name' => 'delphi',
    'db_user' => 'root',
    'db_pass' => '',

    // Адреса, з якої йдуть листи (краще пошта на вашому домені)
    'mail_from' => 'no-reply@example.com',
    // Куди надсилати сповіщення про нові заявки
    'notify_to' => 'delphi.info@gmail.com',

    'timezone'  => 'Europe/Kyiv',
    'max_days_ahead' => 90,   // на скільки днів уперед можна бронювати
];
