<?php

return [
    'cierre_habilitado' => (bool) env('SIPAA_CIERRE_HABILITADO', in_array(env('APP_ENV'), ['local', 'testing'], true)),
];
