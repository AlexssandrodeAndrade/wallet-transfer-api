Wallet Transfer API

API REST desenvolvida em Laravel para simular transferências financeiras entre usuários, implementando regras de negócio, controle transacional, tratamento de concorrência e integração com serviços externos de autorização e notificação.

O projeto foi desenvolvido como parte de um desafio técnico, com foco em clareza arquitetural, boas práticas de desenvolvimento backend e consistência em operações financeiras.

Regras de Negócio

Usuários do tipo merchant (lojista) não podem realizar transferências.

O pagador e o recebedor devem ser usuários distintos.

O pagador deve possuir saldo suficiente para realizar a operação.

A transferência só é efetivada mediante autorização de um serviço externo.

Após a transferência, uma notificação externa é enviada ao recebedor.

Todas as transferências são registradas com status success.

Arquitetura e Decisões Técnicas
Separação de Responsabilidades

Controllers: responsáveis apenas por validação da requisição HTTP e orquestração.

Services: concentram a lógica de negócio e integrações externas.

Models: representam as entidades do domínio.

Essa separação facilita manutenção, testes e evolução do sistema.

Controle Transacional e Concorrência

A operação de transferência é executada dentro de uma transação de banco de dados, utilizando lockForUpdate() para bloquear as carteiras envolvidas.

Essa abordagem evita condições de corrida (race conditions) e garante consistência do saldo em cenários concorrentes.

Precisão em Valores Monetários

Valores monetários são tratados como string no PHP e manipulados utilizando funções da extensão BCMath (bcadd, bcsub, bccomp).

Motivação:

Evitar erros de precisão associados ao uso de float

Garantir compatibilidade com o tipo numeric(15,2) do PostgreSQL

Integrações Externas
AuthorizationService

Responsável por consultar o serviço externo de autorização.

Em caso de negação ou indisponibilidade do serviço, a transferência é bloqueada.

O comportamento segue o princípio fail-fast para operações críticas.

NotificationService

Responsável por enviar notificações externas após a conclusão da transferência.

Executado fora da transação.

Falhas na notificação não impactam a consistência da transferência.

O erro é apenas registrado em log.

Configuração de Ambiente

As integrações externas podem ser habilitadas ou desabilitadas via .env:

AUTHORIZER_ENABLED=true
NOTIFIER_ENABLED=true

Essas flags facilitam testes locais e isolamento de dependências externas.

Endpoint Disponível
Criar Transferência

POST /api/transfer

Request Body (JSON)
{
"value": "10.00",
"payer": 1,
"payee": 2
}

Observações sobre o campo value:

Deve ser string numérica

Maior que zero

Até duas casas decimais

Exemplo válido: "10.50"

Exemplo inválido: "10,50"

Banco de Dados

PostgreSQL

Tipo numeric(15,2) para valores monetários

Transações garantem integridade dos dados

Considerações Finais

O projeto foi desenvolvido com foco em:

Clareza arquitetural

Boas práticas de backend

Segurança em operações financeiras

Aderência ao escopo do desafio, sem complexidade desnecessária

Testes Manuais com Postman
Configuração Básica

Método: POST

URL: http://127.0.0.1:8000/api/transfer

Headers:

Content-Type: application/json

Accept: application/json

Exemplo de Transferência Válida
{
"value": "25.00",
"payer": 1,
"payee": 2
}

Resultado esperado

HTTP 201

Registro criado na tabela transfers

Atualização correta dos saldos

Testes de Erro Comuns

Saldo insuficiente

{
"value": "1000.00",
"payer": 1,
"payee": 2
}

Usuário lojista tentando transferir

{
"value": "10.00",
"payer": 3,
"payee": 2
}

Pagador e recebedor iguais

{
"value": "10.00",
"payer": 1,
"payee": 1
}
