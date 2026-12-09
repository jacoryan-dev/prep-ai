<?php

return [
    'required' => 'Preencha o campo :attribute.',
    'present' => 'Informe :attribute.',
    'string' => 'O campo :attribute deve ser um texto.',
    'integer' => 'Informe um número inteiro em :attribute.',
    'numeric' => 'Informe um número em :attribute.',
    'array' => 'Selecione valores válidos em :attribute.',
    'list' => 'Informe uma lista válida em :attribute.',
    'boolean' => 'Informe uma opção válida em :attribute.',
    'email' => 'Informe um e-mail válido.',
    'exists' => 'O valor selecionado em :attribute está indisponível.',
    'distinct' => 'Remova os valores duplicados em :attribute.',
    'unique' => 'Já existe um cadastro com esse valor em :attribute.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'same' => 'As senhas não conferem. Digite a mesma senha nos dois campos.',
    'password' => [
        'letters' => 'A :attribute deve conter pelo menos uma letra.',
        'mixed' => 'A :attribute deve conter pelo menos uma letra maiúscula e uma minúscula.',
        'numbers' => 'A :attribute deve conter pelo menos um número.',
        'symbols' => 'A :attribute deve conter pelo menos um caractere especial.',
    ],
    'uuid' => 'Atualize a página e tente novamente.',
    'between' => ['numeric' => 'O valor de :attribute deve estar entre :min e :max.'],
    'min' => ['string' => 'O campo :attribute deve ter pelo menos :min caracteres.', 'array' => 'Selecione pelo menos :min item em :attribute.'],
    'max' => ['string' => 'O campo :attribute deve ter até :max caracteres.', 'array' => 'Informe até :max itens em :attribute.'],
    'attributes' => ['name' => 'nome', 'email' => 'e-mail', 'password' => 'senha', 'password_confirmation' => 'confirmação de senha', 'token' => 'código de redefinição', 'choice' => 'alternativa'],
];
