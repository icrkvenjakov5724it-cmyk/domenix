<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reserved Names
    |--------------------------------------------------------------------------
    |
    | Domain labels that the simulated registrar never offers, in lowercase
    | and without the extension. They apply to every extension.
    |
    */

    'reserved_names' => [
        'admin',
        'rnids',
        'registar',
        'test',
        'www',
        // For scenario A2 of the prototype (the requested name is not available).
        'alfa',
        'domenix',
    ],

    /*
     * Days after the expiry in which a domain can still be renewed; afterwards it waits for deletion.
     */
    'grace_days' => 30,

    /*
     * Full names of domains whose renewal the simulated registrar refuses: it stands for a domain
     * that is locked at the registrar.
     */
    'locked_domains' => [
        'kafedunav.net',
    ],

];
