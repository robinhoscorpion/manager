<?php

namespace App\Support;

/**
 * Catálogo dos campos da Ficha de Atendimento (cadastro do cliente no primeiro atendimento).
 *
 * Em Configurações → Ficha de Atendimento o administrador escolhe, para cada campo,
 * se ele aparece no cadastro e se é obrigatório. O padrão reproduz o formulário original.
 *
 * - locked: campo essencial, sempre visível e obrigatório (não pode ser desligado).
 * - rule:   regra de tipo (sempre aplicada quando o campo vem preenchido).
 * - required_option: false = campo sem opção de obrigatoriedade (só exibir/ocultar).
 */
class ServiceFormFields
{
    public const SECTIONS = [
        'titular' => '1º Titular: Identificação e Contato',
        'segundo_titular' => '2º Titular / Acompanhante',
        'familia' => 'Composição Familiar & Renda',
        'endereco' => 'Endereço',
        'atendimento' => 'Origem & Logística do Atendimento',
    ];

    public static function catalog(): array
    {
        return [
            // 1º Titular
            'nome' => ['section' => 'titular', 'label' => 'Nome completo', 'rule' => 'string|max:255', 'visible' => true, 'required' => true, 'locked' => true],
            'cpf' => ['section' => 'titular', 'label' => 'CPF / Documento', 'rule' => 'string|max:20', 'visible' => true, 'required' => false],
            'rg' => ['section' => 'titular', 'label' => 'RG', 'rule' => 'string|max:20', 'visible' => true, 'required' => false],
            'nacionalidade' => ['section' => 'titular', 'label' => 'Nacionalidade', 'rule' => 'string|max:100', 'visible' => true, 'required' => false],
            'dataNascimento' => ['section' => 'titular', 'label' => 'Data de nascimento', 'rule' => 'date', 'visible' => true, 'required' => false],
            'idade' => ['section' => 'titular', 'label' => 'Idade', 'rule' => 'integer|min:0|max:130', 'visible' => true, 'required' => false],
            'celular1' => ['section' => 'titular', 'label' => 'Celular principal', 'rule' => 'string|max:20', 'visible' => true, 'required' => true],
            'celular2' => ['section' => 'titular', 'label' => 'Celular 2 (recado)', 'rule' => 'string|max:20', 'visible' => true, 'required' => false],
            'email' => ['section' => 'titular', 'label' => 'E-mail', 'rule' => 'email|max:255', 'visible' => true, 'required' => true],
            'profissao' => ['section' => 'titular', 'label' => 'Profissão', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'estadoCivil' => ['section' => 'titular', 'label' => 'Estado civil', 'rule' => 'string|max:50', 'visible' => true, 'required' => true],

            // 2º Titular
            'temConjuge' => ['section' => 'segundo_titular', 'label' => 'Seletor "Com 2º titular"', 'rule' => 'boolean', 'visible' => true, 'required' => false, 'required_option' => false,
                'hint' => 'Desligado, o cadastro fica somente com o 1º titular.'],
            'cpfConjuge' => ['section' => 'segundo_titular', 'label' => 'CPF / Documento do 2º titular', 'rule' => 'string|max:20', 'visible' => true, 'required' => false],
            'rgConjuge' => ['section' => 'segundo_titular', 'label' => 'RG do 2º titular', 'rule' => 'string|max:20', 'visible' => true, 'required' => false],
            'dataNascimentoConjuge' => ['section' => 'segundo_titular', 'label' => 'Nascimento do 2º titular', 'rule' => 'date', 'visible' => true, 'required' => false],
            'idadeConjuge' => ['section' => 'segundo_titular', 'label' => 'Idade do 2º titular', 'rule' => 'integer|min:0|max:130', 'visible' => true, 'required' => false],
            'nacionalidadeConjuge' => ['section' => 'segundo_titular', 'label' => 'Nacionalidade do 2º titular', 'rule' => 'string|max:100', 'visible' => true, 'required' => false],
            'estadoCivilConjuge' => ['section' => 'segundo_titular', 'label' => 'Estado civil do 2º titular', 'rule' => 'string|max:50', 'visible' => true, 'required' => true],
            'profissaoConjuge' => ['section' => 'segundo_titular', 'label' => 'Profissão do 2º titular', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'tempoJuntos' => ['section' => 'segundo_titular', 'label' => 'Tempo juntos (casal)', 'rule' => 'string|max:100', 'visible' => true, 'required' => true],

            // Família
            'quantidadeFilhos' => ['section' => 'familia', 'label' => 'Quantidade de filhos', 'rule' => 'integer|min:0', 'visible' => true, 'required' => false],
            'rendaFamiliar' => ['section' => 'familia', 'label' => 'Renda mensal', 'rule' => 'string|max:100', 'visible' => true, 'required' => false],
            'viagensPorAno' => ['section' => 'familia', 'label' => 'Quantidade de viagens por ano', 'rule' => 'integer|min:0|max:365', 'visible' => true, 'required' => false],

            // Endereço
            'cep' => ['section' => 'endereco', 'label' => 'CEP', 'rule' => 'string|max:10', 'visible' => true, 'required' => true],
            'rua' => ['section' => 'endereco', 'label' => 'Logradouro (rua/av.)', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'numero' => ['section' => 'endereco', 'label' => 'Número', 'rule' => 'string|max:20', 'visible' => true, 'required' => false,
                'hint' => 'Em branco, grava "SN".'],
            'bairro' => ['section' => 'endereco', 'label' => 'Bairro', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'cidade' => ['section' => 'endereco', 'label' => 'Cidade', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'estado' => ['section' => 'endereco', 'label' => 'UF', 'rule' => 'string|max:2', 'visible' => true, 'required' => true],
            'complemento' => ['section' => 'endereco', 'label' => 'Complemento', 'rule' => 'string|max:255', 'visible' => false, 'required' => false],
            'pontoReferencia' => ['section' => 'endereco', 'label' => 'Ponto de referência', 'rule' => 'string|max:255', 'visible' => false, 'required' => false],

            // Atendimento
            'local' => ['section' => 'atendimento', 'label' => 'Ponto de captação', 'rule' => 'string|max:255', 'visible' => true, 'required' => true],
            'opc_id' => ['section' => 'atendimento', 'label' => 'Promotor responsável', 'rule' => 'exists:users,id', 'visible' => true, 'required' => true],
            'qualification' => ['section' => 'atendimento', 'label' => 'Qualificação atual', 'rule' => 'string|max:20', 'visible' => true, 'required' => false, 'required_option' => false,
                'hint' => 'Oculto, o atendimento entra como "Q - Qualificado".'],
            'cortesia' => ['section' => 'atendimento', 'label' => 'Cortesias entregues', 'rule' => 'array', 'visible' => true, 'required' => true],
            'observacoes' => ['section' => 'atendimento', 'label' => 'Detalhes adicionais', 'rule' => 'string', 'visible' => true, 'required' => false],
        ];
    }

    /** Campos do 2º titular que só valem quando há 2º titular. */
    public const SECOND_HOLDER_FIELDS = [
        'cpfConjuge', 'rgConjuge', 'dataNascimentoConjuge', 'idadeConjuge', 'nacionalidadeConjuge',
        'estadoCivilConjuge', 'profissaoConjuge', 'tempoJuntos',
    ];

    /**
     * Configuração efetiva: padrão do catálogo + o que foi salvo.
     * @return array<string, array{visible: bool, required: bool}>
     */
    public static function resolve(?array $saved): array
    {
        $saved = is_array($saved) ? $saved : [];
        $out = [];

        foreach (self::catalog() as $key => $def) {
            $visible = array_key_exists('visible', $saved[$key] ?? []) ? (bool) $saved[$key]['visible'] : $def['visible'];
            $required = array_key_exists('required', $saved[$key] ?? []) ? (bool) $saved[$key]['required'] : $def['required'];

            if (!empty($def['locked'])) {
                $visible = true;
                $required = true;
            }
            if (($def['required_option'] ?? true) === false || !$visible) {
                $required = false;
            }

            $out[$key] = ['visible' => $visible, 'required' => $required];
        }

        return $out;
    }

    /** Lista para a tela de configuração (com rótulos, seções e travas). */
    public static function forSettings(?array $saved): array
    {
        $resolved = self::resolve($saved);

        return collect(self::catalog())->map(fn ($def, $key) => [
            'key' => $key,
            'section' => $def['section'],
            'label' => $def['label'],
            'hint' => $def['hint'] ?? null,
            'locked' => !empty($def['locked']),
            'required_option' => ($def['required_option'] ?? true) !== false,
            'visible' => $resolved[$key]['visible'],
            'required' => $resolved[$key]['required'],
        ])->values()->all();
    }

    /**
     * Regras de validação conforme a configuração.
     *
     * @param bool $hasSecondHolder  O atendimento tem 2º titular
     * @param bool $isCouple         A relação do 2º titular é casal (para "tempo juntos")
     */
    /** Campos que, mesmo marcados como obrigatórios na configuração, não são exigidos na edição. */
    public const OPTIONAL_ON_EDIT = ['rg', 'rgConjuge', 'viagensPorAno'];

    public static function rules(array $config, bool $hasSecondHolder, bool $isCouple): array
    {
        $rules = [];

        foreach (self::catalog() as $key => $def) {
            $required = $config[$key]['required'] ?? false;

            if (in_array($key, self::SECOND_HOLDER_FIELDS, true)) {
                $required = $required && $hasSecondHolder && ($key !== 'tempoJuntos' || $isCouple);
            }

            $rules[$key] = ($required ? 'required' : 'nullable') . '|' . $def['rule'];
        }

        // Qualificação: sempre registrada (oculta, o controller grava "Q")
        $rules['qualification'] = 'required|string|max:20';

        // Nome do 2º titular: obrigatório sempre que houver 2º titular
        $rules['nomeConjuge'] = ($hasSecondHolder ? 'required' : 'nullable') . '|string|max:255';

        return $rules;
    }

    public static function attributes(): array
    {
        return collect(self::catalog())->map(fn ($d) => $d['label'])->all() + ['nomeConjuge' => 'Nome do 2º titular'];
    }
}
