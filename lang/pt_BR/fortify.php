<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Linhas de Linguagem do Laravel Fortify
    |--------------------------------------------------------------------------
    */

    'login' => [
        'throttled' => 'Muitas tentativas de login. Tente novamente em :seconds segundos.',
        'failed' => 'Essas credenciais não coincidem com nossos registros.',
    ],

    'passwords' => [
        'sent' => 'Enviamos por email o link de redefinição de senha!',
        'reset' => 'Sua senha foi redefinida!',
        'user' => 'Não conseguimos encontrar um usuário com esse endereço de email.',
        'token' => 'Este token de redefinição de senha é inválido.',
        'throttled' => 'Por favor aguarde antes de tentar novamente.',
    ],

    'registration' => [
        'throttled' => 'Muitas tentativas de registro. Tente novamente em :seconds segundos.',
        'failed' => 'Falha no registro. Verifique os dados fornecidos.',
    ],

    'verification' => [
        'sent' => 'Um novo link de verificação foi enviado para o endereço de email fornecido.',
        'verified' => 'Seu endereço de email foi verificado!',
        'invalid' => 'Link de verificação inválido.',
        'already_verified' => 'Seu endereço de email já foi verificado.',
    ],

    'profile' => [
        'updated' => 'Perfil atualizado com sucesso!',
    ],

    'two_factor' => [
        'enabled' => 'Autenticação de dois fatores ativada com sucesso!',
        'disabled' => 'Autenticação de dois fatores desativada com sucesso!',
        'invalid' => 'Código de autenticação de dois fatores inválido.',
        'recovery_codes_regenerated' => 'Códigos de recuperação regenerados com sucesso!',
    ],

];