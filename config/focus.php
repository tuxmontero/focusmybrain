<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Usuario administrador inicial
    |--------------------------------------------------------------------------
    |
    | El entrypoint crea este usuario en el primer arranque (si no existe).
    | Si ADMIN_PASSWORD está vacío se genera una contraseña aleatoria y se
    | muestra una única vez en los logs del contenedor.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
