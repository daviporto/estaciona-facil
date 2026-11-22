<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver da integração com o Rotativo de BH
    |--------------------------------------------------------------------------
    |
    | O MVP usa o driver "mock". A implementação HTTP real será adicionada
    | depois, sem alterar controllers ou services.
    |
    */
    'driver' => env('ROTATIVO_DRIVER', 'mock'),

    /*
    | Quantos minutos antes do vencimento o renovador automático deve agir.
    */
    'janela_renovacao_minutos' => (int) env('ROTATIVO_JANELA_RENOVACAO_MINUTOS', 10),

    /*
    | Quantos minutos antes do vencimento avisar sessões sem renovação automática.
    */
    'janela_aviso_minutos' => (int) env('ROTATIVO_JANELA_AVISO_MINUTOS', 15),

    'mock' => [
        'falhar_ativacao' => (bool) env('ROTATIVO_MOCK_FALHAR_ATIVACAO', false),
        'falhar_renovacao' => (bool) env('ROTATIVO_MOCK_FALHAR_RENOVACAO', false),
        'falhar_encerramento' => (bool) env('ROTATIVO_MOCK_FALHAR_ENCERRAMENTO', false),
    ],
];
